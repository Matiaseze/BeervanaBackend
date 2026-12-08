# Entornos y deploy del backend

El backend corre en tres entornos. La diferencia entre ellos está únicamente
en las variables de entorno: el código es el mismo en los tres.

| Entorno | Rama | Dónde corre | Base de datos | Mercado Pago |
|---|---|---|---|---|
| Local | la que esté en uso | Docker, `localhost:8000` | PostgreSQL del contenedor | prueba, sin webhook |
| Desarrollo | `dev` | Vercel, entorno *Preview* | Neon, base `beervana` | prueba, con webhook |
| Producción | `main` | Vercel, entorno *Production* | Neon, base `neondb` | prueba (ver el final) |

## Cómo se separan los entornos

Vercel permite darle un alcance a cada variable de entorno. Una misma variable
puede tener tres valores distintos, uno para *Production*, otro para *Preview*
y otro para *Development*, y el deploy toma el que corresponde:

- la rama `main` se deploya como Production y lee las variables de Production;
- cualquier otra rama, `dev` incluida, se deploya como Preview y lee las de
  Preview.

Por eso no hay un archivo de configuración por entorno en el repositorio. Las
variables viven en el panel de Vercel, y los archivos `.env.dev.vercel` y
`.env.prod.vercel` son solo listas de referencia de qué cargar en cada uno.

---

## Entorno local

Levantarlo desde cero son tres comandos, desde la carpeta que contiene a los
dos repositorios:

```bash
cp BeervanaBackend/.env.example BeervanaBackend/.env
docker compose up -d
docker compose exec backend php artisan key:generate
```

Queda el backend en `localhost:8000`, el frontend en `localhost:3000` y
PostgreSQL en el puerto 5432 del contenedor.

Dos detalles de cómo está armado:

- `docker-compose.yml` define `DB_HOST=db` como variable de entorno del
  contenedor, y eso tiene prioridad sobre lo que diga el `.env`. `db` es el
  nombre del servicio de PostgreSQL dentro de la red de Docker Compose y solo
  resuelve entre contenedores.
- El `.env` local no viaja a ningún deploy: está listado en `.gitignore` y en
  `.vercelignore`.

---

## Carga de variables en Vercel

Esto se hace una sola vez por proyecto, y no se puede hacer desde el
repositorio porque son valores que solo existen en el panel.

### 1. Obtener las URL de la rama `dev`

Vercel le asigna a cada rama una URL estable con esta forma:

```
https://<proyecto>-git-<rama>-<scope>.vercel.app
```

El valor exacto aparece en el último deploy de la rama. Hacen falta las dos:
la del proyecto `beervana-backend` y la del proyecto `beervana-frontend`.

### 2. Cargar las variables del backend

En **beervana-backend → Settings → Environment Variables**. Al agregar cada
variable, Vercel pide marcar a qué entornos aplica:

- las de `.env.dev.vercel`, marcando solo **Preview**;
- las de `.env.prod.vercel`, marcando solo **Production**.

Tres de las variables de desarrollo quedaron vacías porque dependen del paso
anterior:

```
APP_URL                  la URL del backend en dev
MERCADOPAGO_URL_RETORNO  la URL del FRONTEND en dev, que es la tienda
MERCADOPAGO_URL_WEBHOOK  APP_URL + /my_api/webhooks/mercadopago
```

### 3. Cargar la variable del frontend

En **beervana-frontend → Settings → Environment Variables**:

```
REACT_APP_API_URL = https://<backend-en-dev>/my_api     → solo Preview
```

Para Production no hace falta cargar nada: el archivo `.env.production` del
repositorio del frontend ya trae el valor correcto. Si se carga igual, gana la
variable de Vercel.

### 4. Volver a deployar los dos proyectos

Create React App incrusta las variables al compilar y no las lee al ejecutar,
así que un cambio en el panel no tiene efecto hasta el próximo deploy. Vale
para los dos proyectos.

---

## La base de datos

Los dos entornos deployados comparten el mismo *endpoint* de Neon y se separan
por base de datos: `neondb` para producción y `beervana` para desarrollo. Eso
alcanza para lo importante, que es que probar en desarrollo no toque los datos
reales, y no costó nada porque las dos bases ya existían en el proyecto.

El límite de este arreglo es que las dos bases comparten la misma CPU: una
consulta lenta en desarrollo se siente en producción.

### Aislamiento completo: branches de Neon

Neon tiene branches, que son copias instantáneas de la base con su propio
endpoint. Es el mecanismo que Neon propone para separar entornos.

1. Panel de Neon → **Branches** → *Create branch*, con nombre `dev` y
   partiendo de `main`.
2. Copiar la cadena de conexión del branch nuevo. El host es distinto e
   incluye el id del branch.
3. En Vercel, reemplazar el `DB_HOST` de **Preview** por ese host, y
   `DB_DATABASE` por `neondb`.

Un branch se crea con una copia de los datos de producción del momento en que
se creó, y se puede volver a crear cuando se quiera para resetear desarrollo.

### Migraciones

Vercel no corre comandos de `artisan` en el deploy, así que las migraciones se
aplican a mano apuntando a Neon:

```bash
docker compose exec -T \
  -e DB_HOST=<host de neon> -e DB_DATABASE=neondb \
  -e DB_USERNAME=<usuario> -e DB_PASSWORD=<password> \
  backend php artisan migrate --force
```

El orden importa: si el código llega al servidor antes que su migración, las
pantallas que usan las tablas nuevas responden error 500. Pasó en noviembre
con las tablas `avisos_de_pago` y `admin_novedades_leidas`, que estuvieron un
rato en el código sin estar en la base.

---

## Qué hay en el repositorio para que el deploy funcione

Laravel no corre en Vercel sin adaptación, porque cada request es una función
serverless con el disco en modo de solo lectura, salvo `/tmp`. Tres archivos
se encargan de eso.

### `vercel.json`

- `functions` declara el runtime `vercel-php@0.8.0`, que trae PHP 8.4. La
  versión 0.9.0 trae PHP 8.5, que imprime avisos de deprecación de
  dependencias que todavía no se actualizaron.
- El bloque `env` manda a `/tmp` todo lo que Laravel quiere escribir en disco:
  los cinco caches (`APP_CONFIG_CACHE`, `APP_EVENTS_CACHE`,
  `APP_PACKAGES_CACHE`, `APP_ROUTES_CACHE`, `APP_SERVICES_CACHE`) y las vistas
  compiladas (`VIEW_COMPILED_PATH`). Sin esto el primer request falla al
  intentar escribir en `bootstrap/cache`.
- `LOG_CHANNEL=stderr` saca el log del disco y lo manda a la salida de error,
  que Vercel captura en los logs de la función. Con el canal de archivo, el
  error visible termina siendo el del logger y no el error real.
- `routes` manda los archivos estáticos a `public/` y todo lo demás a
  `api/index.php`, que es el front controller.

Un detalle del esquema: `vercel.json` no admite propiedades que no estén
definidas, así que no se le pueden agregar claves de comentario.

### `api/php.ini`

Apaga `display_errors`. Los avisos de PHP se imprimen antes de que Laravel
arme la respuesta, así que en una API rompen el JSON: el cliente recibe texto
pegado adelante del cuerpo y el parseo falla sin explicación. Los errores
siguen registrándose.

### `.vercelignore`

Excluye del deploy los `.env`, las dependencias que Vercel instala por su
cuenta, los tests y la configuración de Docker. El motivo principal son los
`.env`: sin este archivo, un deploy hecho con el CLI desde la máquina puede
subir el `.env` local y dejar la app en el servidor leyendo `DB_HOST=db`.

---

## Promover desarrollo a producción

```bash
git checkout main
git merge dev
git push origin main
```

Vercel deploya `main` como Production y toma las variables de Production. No
hay nada más que tocar, salvo revisar si hay migraciones nuevas por aplicar.

---

## Mercado Pago: producción todavía no cobra de verdad

Los tres entornos usan credenciales de prueba, del usuario vendedor de prueba.
Mientras sea así, los pagos en producción los simula el sandbox de Mercado
Pago y no se mueve plata.

Para cobrar en serio hacen falta tres cambios juntos, solo en **Production**:

1. `MERCADOPAGO_ACCESS_TOKEN` con el token de producción de la cuenta real.
2. `MERCADOPAGO_USAR_SANDBOX` en `false`.
3. Volver a crear la caja del QR contra la cuenta real con
   `php artisan mp:caja`, y reemplazar `MERCADOPAGO_USER_ID` y
   `MERCADOPAGO_CAJA` con los valores que devuelve.

Los tres o ninguno. Con el token real y `USAR_SANDBOX=true`, el checkout
apunta al dominio de sandbox y los pagos fallan; y la caja de un usuario de
prueba no existe para la cuenta real.

---

## Qué archivo es qué

| Archivo | Para qué | ¿Va al repositorio? |
|---|---|---|
| `.env` | El entorno local, contra Docker | no |
| `.env.example` | Plantilla sin secretos | sí |
| `.env.dev.vercel` | Lista de referencia para cargar en Preview | no |
| `.env.prod.vercel` | Lista de referencia para cargar en Production | no |

Los dos archivos `.vercel` no los lee nadie: Vercel no lee archivos `.env` del
repositorio. Sirven para saber qué cargar en el panel y con qué valor.

En el frontend es distinto. Ahí los `.env` sí los lee Create React App al
compilar, y por eso `.env.development` y `.env.production` van al repositorio:
no tienen secretos y cualquiera puede leer esos valores en el JavaScript
publicado.
