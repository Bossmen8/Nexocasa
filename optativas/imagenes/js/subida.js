/*
 * OPTATIVA PHP (TRATAMIENTO DE IMÁGENES) - Cargador avanzado de fotos (mejora progresiva).
 *
 * Al elegir los archivos en <input type="file" multiple>, se muestra cada foto con una vista previa y
 * dos campos: título y texto alternativo. Los campos se llaman titulos[i] y alternativos[i], donde i es
 * la posición del archivo en la selección, que es la misma posición que tendrá en $_FILES['fotos'] en PHP.
 * Basado en el ejemplo "Examples" de <input type="file"> de MDN.
 *
 * Sin JavaScript el formulario funciona igual (cargador sencillo): PHP pone los valores por defecto.
 */
(function () {
    'use strict';

    var entrada = document.getElementById('fotos');
    var lista = document.getElementById('lista-fotos');
    if (!entrada || !lista || !window.URL || !URL.createObjectURL) {
        return;
    }
    var tipos = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    var urls = [];   // URL de las vistas previas, para liberarlas al cambiar la selección

    function tamano(bytes) {
        if (bytes < 1024) { return bytes + ' bytes'; }
        if (bytes < 1048576) { return (bytes / 1024).toFixed(1).replace('.', ',') + ' KB'; }
        return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
    }

    function elemento(etiqueta, atributos, texto) {
        var el = document.createElement(etiqueta);
        Object.keys(atributos || {}).forEach(function (nombre) { el.setAttribute(nombre, atributos[nombre]); });
        if (texto) { el.textContent = texto; }   // textContent: el nombre del archivo nunca se interpreta como HTML
        return el;
    }

    function campo(id, nombre, etiqueta, ayuda) {
        var p = elemento('p');
        p.appendChild(elemento('label', { 'for': id }, etiqueta));
        p.appendChild(elemento('br'));
        p.appendChild(elemento('input', { type: 'text', id: id, name: nombre, 'aria-describedby': id + '-ayuda' }));
        p.appendChild(elemento('small', { 'class': 'ayuda', id: id + '-ayuda' }, ayuda));
        return p;
    }

    function mostrar() {
        urls.forEach(function (u) { URL.revokeObjectURL(u); });
        urls = [];
        while (lista.firstChild) { lista.removeChild(lista.firstChild); }

        var ficheros = entrada.files;
        if (!ficheros.length) {
            lista.appendChild(elemento('p', { 'class': 'ayuda' }, 'No has elegido ninguna foto.'));
            return;
        }
        lista.appendChild(elemento('h2', {}, ficheros.length === 1 ? 'Has elegido 1 foto' : 'Has elegido ' + ficheros.length + ' fotos'));
        lista.appendChild(elemento('p', { 'class': 'ayuda' },
            'Escribe el título y el texto alternativo de cada foto. Si los dejas vacíos, el título será el nombre del archivo y el texto alternativo uno por defecto.'));

        var ol = elemento('ol');
        Array.prototype.forEach.call(ficheros, function (fichero, i) {
            var li = elemento('li', { 'class': 'foto-subida' });
            var valida = tipos.indexOf(fichero.type) !== -1;
            if (valida) {
                var url = URL.createObjectURL(fichero);
                urls.push(url);
                li.appendChild(elemento('img', { src: url, alt: '', width: '160' }));   // decorativa: ya hay un título
            } else {
                li.appendChild(elemento('p', { 'class': 'mensaje-error' }, 'No es una imagen JPEG, PNG, GIF ni WebP: no se subirá.'));
            }
            var datos = elemento('div');
            datos.appendChild(elemento('p', { 'class': 'nombre-archivo' }, fichero.name + ' (' + tamano(fichero.size) + ')'));
            if (valida) {
                datos.appendChild(campo('titulo-' + i, 'titulos[' + i + ']', 'Título', 'Por defecto: ' + fichero.name));
                datos.appendChild(campo('alternativo-' + i, 'alternativos[' + i + ']', 'Texto alternativo',
                    'Describe lo que se ve, de 10 a 255 caracteres. Ejemplo: Salón con chimenea y dos sofás'));
            }
            li.appendChild(datos);
            ol.appendChild(li);
        });
        lista.appendChild(ol);
    }

    entrada.addEventListener('change', mostrar);
    if (entrada.files && entrada.files.length) {
        mostrar();   // al volver atrás, algunos navegadores conservan la selección
    }
}());
