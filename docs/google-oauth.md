# Ingreso con Google

La tienda permite entrar con una cuenta de Google, además del formulario de
email y contraseña. No hay ningún servicio de autenticación intermedio: el
backend habla directo con Google.

Vale la pena aclararlo porque es una confusión frecuente. Neon es una base de
datos PostgreSQL administrada y no participa de la autenticación. Firebase
tampoco está en juego. Lo único que hace la base es guardar una columna
`google_id` en la tabla `users`.

## Qué flujo se usa

De las dos formas de integrar Google, acá se usa la del **ID token**:

1. El frontend muestra el botón oficial de Google.
2. La persona elige su cuenta en una ventana emergente de Google.
3. Google devuelve al frontend un **ID token**, que es un JWT firmado.
4. El frontend lo manda al backend en `POST /my_api/auth/google`.
5. El backend verifica la firma, busca o crea el usuario y responde con un
   token de Sanctum, igual que `POST /my_api/login`.

La otra forma habitual es el flujo de redirección, con Laravel Socialite. Se
descartó por tres motivos concretos:

- Google acepta `http://localhost:3000` como origen autorizado, así que el
  flujo de ID token se prueba en local sin exponer nada. El flujo de
  redirección necesita registrar una URL de callback por entorno.
- En la redirección el token del backend vuelve al frontend dentro de la URL,
  que queda en el historial del navegador y en los logs del servidor.
- Socialite está pensado para aplicaciones que manejan la sesión del lado del
  servidor. Acá la sesión la tiene React, con un token de Sanctum.

## Configuración en Google Cloud Console

Se hace una vez. Lo que queda al final es un **Client ID**.

1. Crear un proyecto en <https://console.cloud.google.com>.
2. **APIs & Services → OAuth consent screen**. Tipo *External*, y alcanza
   dejarlo en estado *Testing*.
3. **APIs & Services → Credentials → Create credentials → OAuth client ID**,
   de tipo **Web application**.
4. En **Authorized JavaScript origins**, los tres orígenes del frontend:

   ```
   http://localhost:3000
   https://beervana-frontend.vercel.app
   https://beervana-frontend-git-dev-<scope>.vercel.app
   ```

5. **Authorized redirect URIs** queda vacío. El flujo de ID token no redirige
   a ninguna parte, y es parte de por qué es más simple.

El **client secret** que Google muestra junto al Client ID **no se usa** en
este flujo. El Client ID es público por diseño: viaja en el JavaScript del
frontend y cualquiera puede leerlo.

### Por qué el estado *Testing* no limita nada acá

Un proyecto en estado *Testing* normalmente solo deja entrar a las cuentas que
figuran en la lista de *test users*, con un tope de 100, les muestra una
pantalla de advertencia y les caduca la autorización a los siete días.

Nada de eso aplica a este proyecto, porque hay una excepción para las
aplicaciones que piden únicamente los permisos básicos de identidad: `openid`,
`email` y `profile`. El botón de Google que usa la tienda pide exactamente
esos tres y ninguno más. La documentación de Google lo dice así:

> your users do not need to be in the trusted user list, they will not see a
> warning message, and their authorizations will not expire after 7 days.

En la práctica: **cualquier cuenta de Google puede entrar a la tienda sin
agregarla a ninguna lista**, incluso con el proyecto sin publicar. La lista de
*test users* queda como algo que no hace falta tocar.

La excepción se pierde en el momento en que la aplicación pida cualquier otro
permiso, por ejemplo leer el calendario o los contactos. Ahí vuelven el tope
de 100, la advertencia, la caducidad a los siete días y, para publicar, la
verificación de Google, que es un trámite de semanas.

### No existen cuentas de Google de prueba

Conviene decirlo porque es la expectativa natural después de integrar Mercado
Pago, donde hacen falta dos cuentas ficticias creadas por API.

Google no tiene nada de eso. *Sign in with Google* autentica siempre una
cuenta real, y los *test users* del panel son cuentas reales de Google que se
agregan a una lista blanca, no credenciales falsas que Google emita.

La otra diferencia con Mercado Pago es que acá **se puede usar la cuenta
propia**: no existe la restricción de que las dos partes tengan que ser
distintas. Para probar con varias cuentas, lo que se hace es crear una cuenta
de Gmail gratuita más, o abrir otro perfil del navegador.

Para los tests automatizados no se usa Google en absoluto: se simula la
respuesta, igual que `tests/Feature/MercadoPagoTest.php` simula la API de
Mercado Pago con `Http::fake`.

## Variables de entorno

El mismo Client ID va en los dos repositorios, porque los dos lo necesitan: el
frontend para dibujar el botón y el backend para verificar que el token fue
emitido para esta aplicación.

| Repositorio | Variable | Dónde |
|---|---|---|
| Backend | `GOOGLE_CLIENT_ID` | `.env`, y en Vercel con alcance Preview y Production |
| Frontend | `REACT_APP_GOOGLE_CLIENT_ID` | `.env.development` y `.env.production` |

Un solo cliente OAuth con los tres orígenes autorizados cubre los tres
entornos. La alternativa, más prolija, es un cliente por entorno con un Client
ID distinto en cada alcance de Vercel.

Si la variable del frontend falta, el botón no se dibuja y queda solo el
formulario. Si falta la del backend, el endpoint responde 503 con un mensaje
que lo dice.

## Cómo verifica el backend el token

Está en `app/Services/GoogleIdToken.php`. Son cuatro comprobaciones:

| Qué se verifica | Contra qué | Qué evita |
|---|---|---|
| Firma | las claves públicas de Google | un token inventado |
| `iss` | `accounts.google.com` | un token de otro emisor |
| `aud` | el Client ID del proyecto | un token legítimo de Google pero emitido para **otra** aplicación |
| `exp` | la hora actual | un token viejo reutilizado |

La de `aud` es la que suele olvidarse y es la que importa: sin ella, alcanza
con un ID token válido de cualquier aplicación de Google para entrar.

Las claves públicas se bajan de `https://www.googleapis.com/oauth2/v3/certs` y
se cachean una hora. El cache está configurado contra la base de datos
(`CACHE_STORE=database`), así que esto también funciona en Vercel, donde el
disco es de solo lectura pero la base no.

La librería es `firebase/php-jwt`, que son unos pocos archivos. El nombre es
una coincidencia desafortunada: es una librería de JWT publicada originalmente
por ese equipo y no tiene relación con Firebase. La alternativa oficial de
Google es `google/apiclient`, que arrastra `google/apiclient-services`, con
cientos de megabytes de definiciones de APIs que este proyecto no usa; en una
función serverless eso es un problema de tamaño.

## Qué pasa con la cuenta

El endpoint está en `AuthController@google`. El orden de búsqueda es:

1. **Por `google_id`.** Es el claim `sub` del token, el identificador que
   Google recomienda usar. No se busca por email porque el email de una cuenta
   de Google puede cambiar y el `sub` no.
2. **Por email, si no hubo coincidencia.** Si ya existe una cuenta con ese
   email y Google informa el email como verificado, las cuentas se vinculan:
   se le escribe el `google_id` a la cuenta existente. Si el email no está
   verificado, se rechaza con un mensaje que pide usar la contraseña. Sin esa
   condición, cualquiera que registre ese email en un proveedor que no lo
   verifica se queda con la cuenta.
3. **Se crea la cuenta**, si no existía ninguna.

Las cuentas creadas por este camino son siempre de rol `cliente`. El panel de
administración no tiene botón de Google, y el personal se sigue dando de alta
desde el panel con email y contraseña. Es la misma regla que ya estaba escrita
en el modelo: para trabajar en el local hay que tener una cuenta creada por un
administrador, no una que cualquiera pueda abrir sola.

Vincular no cambia el rol. Un empleado que ya tiene cuenta y además entra una
vez con Google sigue siendo empleado y conserva su contraseña.

El bloqueo de cuentas se aplica igual que en el login normal. Sin eso, una
cuenta bloqueada tendría una puerta de atrás por Google.

## Qué cambió en la base de datos

La migración `2026_12_06_000000_add_google_a_users` hace dos cosas:

- agrega `google_id`, de texto, nulo y único;
- vuelve **nula** la columna `password`.

Lo segundo es necesario porque quien entra solo con Google no tiene
contraseña, y la columna era `NOT NULL`.

Eso tiene una consecuencia en el login con contraseña, ya resuelta: la
comprobación era `Hash::check($request->password, $user->password)`, y pasarle
`null` al segundo parámetro, que está declarado como `string`, es un
*TypeError* en PHP 8. Sin el arreglo, una cuenta de Google que probara el
formulario recibía un error 500 en lugar del mensaje de credenciales
inválidas. El `AuthController` ahora descarta primero el caso de contraseña
nula.

## Cómo se prueba

1. `docker compose up -d` y entrar a <http://localhost:3000/login>.
2. El botón "Continuar con Google" aparece arriba del formulario, con un
   separador en medio. Está también en la pantalla de registro: para Google no
   hay diferencia entre registrarse e ingresar, es el mismo endpoint y crea la
   cuenta si no existe.
3. Elegir una cuenta en la ventana emergente. Sirve cualquier cuenta de
   Google, la propia incluida.

La cuenta queda con rol `cliente` y sin contraseña. Se puede comprobar así:

```bash
docker compose exec db psql -U beervana -d beervana \
  -c "select email, rol, google_id is not null as con_google, password is null as sin_password from users where google_id is not null;"
```

## Si algo falla

| Síntoma | Causa | Qué revisar |
|---|---|---|
| El botón no aparece | Falta `REACT_APP_GOOGLE_CLIENT_ID` | Que esté en el `.env` y que se haya reiniciado `npm start`, porque el valor se incrusta al compilar |
| El botón aparece y no abre nada | El origen no está autorizado | Que la URL exacta esté en *Authorized JavaScript origins*, con el puerto |
| 503 "no está configurado" | Falta `GOOGLE_CLIENT_ID` en el backend | Cargarlo y correr `php artisan config:clear` |
| "No pudimos validar tu cuenta de Google" | El token no pasó una de las cuatro comprobaciones | El log del backend, que anota el motivo exacto con el prefijo `Google:` |
| "Ya existe una cuenta con ese email" | Hay una cuenta con ese email y Google no informa el email como verificado | Entrar con la contraseña |
| Error 403 de Google | La cuenta es de Google Workspace y su administrador bloquea la aplicación, o tiene Advanced Protection activado | Probar con una cuenta personal de Gmail |

## Qué archivos lo componen

| Archivo | Qué hace |
|---|---|
| `app/Services/GoogleIdToken.php` | Verifica el token y cachea las claves de Google |
| `app/Http/Controllers/Api/AuthController.php` | El endpoint, y la búsqueda o creación de la cuenta |
| `config/services.php` | Lee `GOOGLE_CLIENT_ID` |
| `routes/api.php` | `POST /my_api/auth/google` |
| `database/migrations/2026_12_06_000000_add_google_a_users.php` | `google_id` y `password` nula |

En el frontend:

| Archivo | Qué hace |
|---|---|
| `src/services/google.js` | Carga el script de Google una sola vez por pestaña |
| `src/components/BotonGoogle.js` | El botón y el separador |
| `src/services/auth.js` | `loginConGoogle()`, que postea el token |
| `src/hooks/useEntrar.js` | Lo que pasa después del token, compartido con el login y el registro |

No se usa ninguna librería de React para esto: el botón lo dibuja el script
oficial de Google dentro de un `div`.
