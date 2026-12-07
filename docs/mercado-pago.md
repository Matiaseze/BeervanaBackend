# Pagos con Mercado Pago

La integración es con **Checkout Pro** y hoy corre con credenciales de prueba
en los tres entornos. Con credenciales de prueba no se mueve plata real: se
paga con tarjetas de prueba y las cuentas son ficticias.

Hay dos caminos de cobro, y los dos terminan en el mismo lugar:

- **Desde la tienda**, el cliente abre el checkout de Mercado Pago y paga con
  el medio que quiera.
- **Desde el mostrador**, el cajero muestra un QR que el cliente escanea con
  su celular.

## Los dos modos del servicio

`MERCADOPAGO_MODO` decide con quién habla el backend:

| Valor | Qué hace |
|---|---|
| `real` | Habla con la API de Mercado Pago. Es el valor en uso. |
| `simulado` | No llama a nadie. El checkout es una pantalla propia con dos botones, uno que aprueba y otro que rechaza. |

El flujo es el mismo en los dos: lo único que cambia es quién responde. Los
controladores, el webhook y las pantallas no se enteran de la diferencia, así
que lo que funciona en modo simulado funciona igual en el real. Las dos rutas
del modo simulado responden 404 cuando el modo es `real`, así que en
producción no existen.

Cambiar de modo es una línea del `.env` y después:

```bash
docker compose exec backend php artisan config:clear
```

Sin ese comando, Laravel sigue leyendo la configuración cacheada y parece que
el cambio no tuvo efecto.

---

## Configuración en el panel de Mercado Pago

### 1. Crear la aplicación

En <https://www.mercadopago.com.ar/developers/panel>, con una cuenta personal
de Mercado Pago; no hace falta una cuenta de negocio.

**Tus integraciones → Crear aplicación**, con modelo de integración
**Pagos online → Checkout Pro**.

El formulario pide una URL del sitio y un *Redirect URI*. Ninguno de los dos
participa del pago:

| Campo | Para qué es | Qué se puso |
|---|---|---|
| URL del sitio | Informativo, aparece en el perfil público | `https://beervana-frontend.vercel.app` |
| Redirect URI | Solo para el modelo *marketplace*, donde otros vendedores autorizan a la aplicación a cobrar por ellos | vacío |

Adónde vuelve el cliente después de pagar no se configura en el panel: viaja
en cada preferencia de pago y sale de `MERCADOPAGO_URL_RETORNO`.

### 2. Copiar las credenciales de prueba

Dentro de la aplicación, en **Credenciales de prueba**, no en las de
producción. Hay dos valores:

| Valor | Cómo empieza | Para qué |
|---|---|---|
| Public Key | `TEST-` o `APP_USR-` | El frontend. Hoy no se usa: es para Bricks. |
| Access Token | `TEST-` o `APP_USR-` | El backend. Es el que importa. |

El Access Token equivale a una contraseña de la cuenta. Va únicamente en el
`.env`, que está en `.gitignore`.

### 3. Crear los usuarios de prueba

Acá está la restricción que más confunde la primera vez: **no se puede pagar a
la propia cuenta**. Mercado Pago rechaza el pago si el comprador es el dueño
de la aplicación. Hacen falta dos cuentas ficticias.

Con el Access Token de prueba, dos veces:

```bash
curl -X POST https://api.mercadopago.com/users/test_user \
  -H "Authorization: Bearer <access-token>" \
  -H "Content-Type: application/json" \
  -d '{"site_id":"MLA"}'
```

Cada llamada devuelve una cuenta:

```json
{ "id": 123456789, "email": "test_user_12345678@testuser.com", "password": "qatest1234" }
```

Una hace de vendedor y la otra de comprador:

- **Vendedor**: con esa cuenta se entra al panel de developers y se crea ahí la
  aplicación. Su Access Token es el que va al `.env`.
- **Comprador**: es con la que se inicia sesión en el checkout al probar.

Hay una regla que aparece como error genérico y conviene tener presente: las
dos partes de un pago tienen que ser del mismo tipo. Si el vendedor es la
cuenta real y el comprador es un usuario de prueba, Mercado Pago responde
"una de las partes con la que intentás hacer el pago es de prueba". Eso es lo
que controla `MERCADOPAGO_USAR_SANDBOX`: en `true`, el checkout apunta al
dominio de sandbox, que es donde viven los usuarios de prueba.

### 4. Crear la caja para el QR

El QR del mostrador no es el mismo mecanismo que el link del checkout: es un
QR presencial, y Mercado Pago lo asocia a una caja (un *POS*) de una sucursal.
Se crean una sola vez:

```bash
docker compose exec backend php artisan mp:caja
```

El comando devuelve el `MERCADOPAGO_USER_ID` y el `MERCADOPAGO_CAJA` que van
al `.env`. Sin esos dos valores el QR no se puede generar y el mostrador cae
al link del checkout.

---

## Variables de entorno

```env
MERCADOPAGO_ACCESS_TOKEN=
MERCADOPAGO_PUBLIC_KEY=
MERCADOPAGO_MONEDA=ARS
MERCADOPAGO_MODO=real
MERCADOPAGO_URL_RETORNO=http://localhost:3000
MERCADOPAGO_URL_WEBHOOK=
MERCADOPAGO_AUTO_RETURN=true
MERCADOPAGO_USAR_SANDBOX=false
MERCADOPAGO_USER_ID=
MERCADOPAGO_CAJA=
```

`MERCADOPAGO_URL_RETORNO` apunta a la **tienda**, no al backend: la ruta
`/pedidos/{codigo}` a la que vuelve el cliente es de React.

Los valores de cada entorno deployado están en `.env.dev.vercel` y
`.env.prod.vercel`, y se cargan en el panel de Vercel: ver
[entornos.md](entornos.md).

---

## Tarjetas de prueba

En el checkout sirve cualquiera de estas, con vencimiento `11/30`, CVV `123` y
DNI `12345678`:

| Tarjeta | Número |
|---|---|
| Mastercard | `5031 7557 3453 0604` |
| Visa | `4509 9535 6623 3704` |
| American Express | `3711 803032 57522` |

El resultado lo decide el **nombre del titular**, no el número:

| Titular | Resultado |
|---|---|
| `APRO` | Aprobado |
| `OTHE` | Rechazado por error general |
| `CONT` | Pendiente |
| `FUND` | Rechazado por fondos insuficientes |

---

## Cómo se prueban los dos flujos

### El cliente paga desde la tienda

1. Armar un carrito en <http://localhost:3000> y confirmar el pedido.
2. En el detalle del pedido, **Pagar con Mercado Pago**. Hay dos opciones: el
   QR, que se muestra en la misma pantalla, y el checkout, que abre en una
   pestaña nueva para no perder la de la tienda.
3. Pagar con el comprador de prueba y una tarjeta de prueba.
4. La pantalla de la tienda consulta el estado sola y, cuando Mercado Pago
   confirma, muestra la factura.

Después del pago, el stock de las cervezas del pedido tiene que haber bajado,
y la factura tiene que decir `mercadopago` en el medio de pago.

### El cajero cobra en el mostrador

1. Entrar al panel como empleado o administrador, y abrir **Mostrador**.
2. Buscar el pedido por su código, con la forma `BV-XXXXXX`.
3. **Cobrar con Mercado Pago**. Aparece un QR y un link.
4. Escanear el QR con el celular, o abrir el link, y pagar.
5. La pantalla se actualiza sola: consulta cada 3 segundos y avisa cuando el
   pago se acredita.

La factura queda a nombre del cajero que cobró, y por eso aparece en su
pantalla de *Mis cobros*.

---

## Por qué funciona en local sin exponer nada

Mercado Pago tiene dos restricciones que suelen frenar la prueba en local:

1. **Rechaza `localhost` en las `back_urls`.** No ignora el campo: falla la
   preferencia completa, y el error no dice cuál es el campo que le molesta.
2. **No puede alcanzar `localhost` para el webhook**, porque desde internet
   esa dirección no existe.

El backend esquiva las dos. Detecta si las URL configuradas son públicas y, si
no lo son, directamente no las manda. Sin `back_urls` el checkout funciona
igual, con la diferencia de que el cliente no vuelve solo a la tienda; y sin
webhook, el sistema le pregunta el estado a Mercado Pago por su cuenta, el
mostrador cada 3 segundos y la tienda al volver del checkout.

Qué cambia según el caso:

| | Local, sin exponer nada | Con un dominio público |
|---|---|---|
| Mostrador, el cajero cobra | igual | igual |
| Tienda, el cliente paga | vuelve a mano | vuelve solo |
| Confirmación | hasta 3 segundos | inmediata |

Para probar la vuelta automática y el webhook en local hacen falta dos túneles
y dos variables:

```bash
ngrok http 3000    # el frontend, para las back_urls
ngrok http 8000    # el backend, para el webhook
```

```env
MERCADOPAGO_URL_RETORNO=https://abc123.ngrok-free.app
MERCADOPAGO_URL_WEBHOOK=https://xyz789.ngrok-free.app/my_api/webhooks/mercadopago
```

Con un `config:clear`, el sistema detecta solo que las URL ya no son locales y
empieza a mandarlas. No hay que tocar código.

---

## Si algo falla

| Síntoma | Causa | Qué revisar |
|---|---|---|
| 503 "no está configurado" | Falta el Access Token | Cargarlo y correr `config:clear` |
| 502 "no se pudo conectar" | Token inválido o vencido | Volver a copiarlo del panel |
| `invalid back_urls` o `invalid auto_return` | Le llegó una URL local | Que `MERCADOPAGO_URL_RETORNO` no sea localhost, o dejarlo así: el backend no la manda |
| Se pagó y no volvió a la tienda | En local no hay `back_urls`, es lo esperado | Volver a la pestaña de la tienda; el pago ya está acreditado |
| El pago sale rechazado siempre | Se está pagando con la propia cuenta | Usar el comprador de prueba |
| "Una de las partes es de prueba" | El vendedor y el comprador no son del mismo tipo | Que el Access Token sea del vendedor de prueba y que `MERCADOPAGO_USAR_SANDBOX` esté en `true` |
| Se pagó y el pedido sigue pendiente | El webhook no llegó, normal en local | La pantalla consulta sola cada 3 segundos |
| El QR no se genera | Falta la caja | Correr `php artisan mp:caja` y cargar los dos valores |

Los errores quedan en `storage/logs/laravel.log` con el prefijo `MP:`.

---

## Cómo está armado

```
                       ┌──────────────────┐
   tienda ────────────>│                  │
   (el cliente paga)   │ CobroMercadoPago │──> MercadoPago (API de MP)
   mostrador ─────────>│                  │
   (el cajero cobra)   │                  │──> RegistrarCobro
                       └──────────────────┘         │
                              ▲                     ├─> descuenta stock
                              │                     └─> emite la factura
                       webhook de MP
```

Tres decisiones del diseño:

**El cobro ocurre en un solo lugar.** `RegistrarCobro` descuenta el stock y
emite la factura, y lo usan los tres caminos. Antes esa lógica estaba copiada
en dos controladores; con Mercado Pago habrían sido tres, y la copia que
alguien se olvidara de actualizar iba a fallar en silencio.

**Al webhook no se le cree el estado.** La ruta es pública porque la llama
Mercado Pago, no una persona. Del aviso se toma solo el id del pago, y el
estado se le pregunta a Mercado Pago. Si se confiara en el `status` que viene
en el cuerpo, cualquiera que descubra la URL podría mandar un `approved` y
llevarse la mercadería sin pagar.

**Cobrar dos veces significa cosas distintas según quién pregunte.** Mercado
Pago reintenta el mismo aviso varias veces, así que ahí el segundo intento
tiene que devolver la factura que ya existe sin descontar stock de nuevo. Pero
un cajero que hace doble click necesita que le digan que ya se cobró: un
éxito silencioso se lee como "listo, cobré" cuando nadie cobró nada. Por eso
la idempotencia es un parámetro y no el comportamiento por omisión.

Los tests están en `tests/Feature/MercadoPagoTest.php`. Simulan la API de
Mercado Pago con `Http::fake`, así que corren sin internet y sin cuenta.
