# Beervana

Aplicación e-commerce de venta de cervezas.

## Sobre este repositorio

Es un fork de [rodrigo-arnaiz/Beervana](https://github.com/rodrigo-arnaiz/Beervana),
donde estaba el backend anterior.

La copia se armó para probar la migración de Laravel y el despliegue en Vercel
sin arrastrar al repositorio original mientras las pruebas estaban en el aire:
por eso se hizo otro repositorio y se subió a otra cuenta. Las pruebas
quedaron, el trabajo siguió acá y este pasó a ser el backend de producción.

## Backend (Desarrollado en Laravel)

Incluye la gestión completa de Marcas, Tipos de Fermentación, Estilos y Cervezas, permitiendo realizar operaciones de creación, modificación y eliminación.
Además, contará con un sistema de login para que los usuarios administrativos puedan acceder a la aplicación de forma segura.

Repositorio: https://github.com/Matiaseze/BeervanaBackend

## Frontend (Desarrollado en React)
Permite a los usuarios explorar las distintas cervezas disponibles para la venta. Para realizar compras, el cliente deberá iniciar sesión.
Incorpora un carrito de compras dinámico, desde el cual se pueden añadir o quitar productos fácilmente.
También ofrece filtros de búsqueda para mejorar la experiencia del usuario, permitiendo refinar los resultados por marca, tipo de fermentación y tipo de envase.

Repositorio: https://github.com/Matiaseze/BeervanaFrontend

## Entornos publicados

| | Producción (rama `main`) | Preview (rama `dev`) |
|---|---|---|
| Panel de administración | https://beervana-backend.vercel.app/login | https://beervana-backend-preview.vercel.app/login |
| API | https://beervana-backend.vercel.app/my_api | https://beervana-backend-preview.vercel.app/my_api |
| Tienda | https://beervana-frontend.vercel.app | https://beervana-frontend-preview.vercel.app |

La URL de preview es la de producción con `-preview` agregado al nombre del proyecto.

## Integrantes
- Arnaiz Rodrigo
- Barea Matias
- Perez Luciana

## Documentación

| Guía | De qué trata |
|---|---|
| [docs/entornos.md](docs/entornos.md) | Los tres entornos, las variables de cada uno y cómo está preparado el deploy en Vercel |
| [docs/mercado-pago.md](docs/mercado-pago.md) | La integración de pagos: configuración en el panel, usuarios y tarjetas de prueba, y los dos flujos de cobro |
| [docs/google-oauth.md](docs/google-oauth.md) | El ingreso con Google: configuración en Google Cloud y cómo se verifica el token |
