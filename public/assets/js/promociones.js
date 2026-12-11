const buscarProducto = document.querySelector('#buscar-producto');
const filtrarMarca = document.querySelector('#filtrar-marca');
const descuento = document.querySelector('#porcentaje');
const seleccionarResultados = document.querySelector('#seleccionar-resultados');
const selectorProductos = document.querySelector('#productos-promocion');
const filas = [...selectorProductos.querySelectorAll('[data-marca]')].map(fila => ({
  fila, casilla: fila.querySelector('input'),
}));
const tabla = document.querySelector('#precios-promocion');
const total = document.querySelector('#total-productos');
const moneda = new Intl.NumberFormat('es-AR', { style: 'currency', currency: 'ARS' });
const normalizar = texto => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();

function actualizarPromocion() {
  const consulta = normalizar(buscarProducto.value.trim());
  const visibles = [];
  const seleccionados = [];
  for (const { fila, casilla } of filas) {
    fila.hidden = !normalizar(fila.dataset.nombre).includes(consulta)
      || Boolean(filtrarMarca.value && fila.dataset.marca !== filtrarMarca.value);
    fila.classList.toggle('d-block', !fila.hidden);
    if (!fila.hidden) visibles.push(casilla);
    if (casilla.checked) seleccionados.push(fila);
  }
  const marcados = visibles.filter(casilla => casilla.checked).length;
  seleccionarResultados.disabled = visibles.length === 0;
  seleccionarResultados.checked = marcados > 0 && marcados === visibles.length;
  seleccionarResultados.indeterminate = marcados > 0 && marcados < visibles.length;
  total.textContent = `${seleccionados.length} productos seleccionados`;

  const porcentaje = descuento.validity.valid ? Number(descuento.value) : 0;
  const contenido = document.createDocumentFragment();
  for (const fila of seleccionados) {
    const precio = Number(fila.dataset.precio);
    const centavos = Math.round(precio * 100);
    const final = Math.round(centavos * (100 - porcentaje) / 100) / 100;
    const renglon = document.createElement('tr');
    for (const valor of [fila.dataset.nombre, moneda.format(precio), moneda.format(final)]) {
      renglon.insertCell().textContent = valor;
    }
    contenido.append(renglon);
  }
  tabla.replaceChildren(contenido);
}

buscarProducto.addEventListener('input', actualizarPromocion);
filtrarMarca.addEventListener('change', actualizarPromocion);
descuento.addEventListener('input', actualizarPromocion);
selectorProductos.addEventListener('change', actualizarPromocion);
seleccionarResultados.addEventListener('change', () => {
  for (const { fila, casilla } of filas) {
    if (!fila.hidden) casilla.checked = seleccionarResultados.checked;
  }
  actualizarPromocion();
});
actualizarPromocion();
