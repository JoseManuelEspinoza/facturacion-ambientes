// Lee un .xlsx (zip) sin dependencias: recorre las cabeceras locales del zip y
// descomprime cada archivo con zlib. Suficiente para verificar el contenido en las pruebas.
const zlib = require('zlib');

function leerZip(buffer) {
  const archivos = {};
  let i = 0;
  while (i + 30 <= buffer.length && buffer.readUInt32LE(i) === 0x04034b50) {
    const metodo = buffer.readUInt16LE(i + 8);
    const tamComprimido = buffer.readUInt32LE(i + 18);
    const largoNombre = buffer.readUInt16LE(i + 26);
    const largoExtra = buffer.readUInt16LE(i + 28);
    const nombre = buffer.toString('utf8', i + 30, i + 30 + largoNombre);
    const inicio = i + 30 + largoNombre + largoExtra;
    const datos = buffer.subarray(inicio, inicio + tamComprimido);
    archivos[nombre] = (metodo === 8 ? zlib.inflateRawSync(datos) : datos).toString('utf8');
    i = inicio + tamComprimido;
  }
  return archivos;
}

module.exports = { leerZip };
