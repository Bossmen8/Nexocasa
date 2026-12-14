<?php
/*
 * OPTATIVA PHP (DOM) - "Exportar mis datos" (parte privada).
 * Explica qué contiene la exportación y tiene el botón que la descarga (formulario POST con token CSRF
 * hacia exportar-xml.php). Muestra un resumen de lo que se va a exportar.
 */
require_once __DIR__ . '/../comun/contexto.php';
requerirAcceso();
require_once RAIZ_APP . '/includes/resumen-usuario.php';

[$anuncios, $totalFotos, $totalMensajes] = resumenUsuario(idUsuarioActual());

$titulo = 'Exportar mis datos';
$zona = 'privada';
require_once RAIZ_APP . '/includes/cabecera.php';
require_once RAIZ_APP . '/includes/inicio.php';
?>
<main id="contenido">
<h1><i class="fa-solid fa-file-export" aria-hidden="true"></i> Exportar mis datos</h1>
<p>Puedes descargar en un fichero <strong>XML</strong> toda la información que Nexocasa guarda sobre ti: te sirve como
copia de seguridad o para llevarte tus datos a otro servicio (derecho a la portabilidad de los datos, artículo 20 del
Reglamento General de Protección de Datos).</p>
<section class="conBorde">
<h2>¿Qué contiene el fichero?</h2>
<ul class="lista-simple">
<li><strong>Tu perfil</strong>: identificador, nombre de usuario, correo electrónico, sexo, fecha de nacimiento, ciudad,
país, foto, fecha de registro y estilo visual. <em>Por seguridad, nunca se incluye tu contraseña.</em></li>
<li><strong>Tus anuncios (<?= count($anuncios) ?>)</strong>, cada uno con sus características, sus fotos
(<?= $totalFotos ?> en total: título, texto alternativo y nombre del fichero) y las solicitudes de folleto publicitario.</li>
<li><strong>Tus mensajes (<?= $totalMensajes ?>)</strong>, enviados y recibidos.</li>
</ul>
<p>El fichero sigue el esquema <a href="<?= e(opt('dom/exportacion.xsd')) ?>">exportacion.xsd</a>, que describe sus etiquetas y atributos.</p>
<form action="<?= e(opt('dom/exportar-xml.php')) ?>" method="post">
<?= campoCSRF() ?>
<p><button type="submit"><i class="fa-solid fa-download" aria-hidden="true"></i>Descargar mis datos (XML)</button></p>
</form>
</section>
<p><a href="menu-usuario.php"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Volver al menú de usuario</a></p>
</main>
<?php require_once RAIZ_APP . '/includes/pie.php'; ?>
