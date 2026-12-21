<?php
/*
 * PRÁCTICA 10 - Respuesta a "Eliminar foto": borra la foto de la tabla Fotos si es de un anuncio del
 * usuario. Si era la foto principal del anuncio, pasa a serlo la primera de las que quedan (o ninguna).
 * PRÁCTICA 11: después del DELETE se borra el fichero de la foto del servidor (si ninguna otra foto ni
 * ningún anuncio lo usa: en los datos de ejemplo varias fotos comparten el mismo fichero).
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/fotos-usuario.php';
require_once 'includes/ficheros.php';   // práctica 11
requerirPost('mis-anuncios.php');
comprobarCSRF('mis-anuncios.php');

$idFoto = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$foto = fotoDelUsuario($idFoto === false ? null : $idFoto);
$filas = 0;
$nuevaPrincipal = null;
$ficheroBorrado = false;
if ($foto !== null) {
    [$filas] = ejecutar('DELETE FROM Fotos WHERE IdFoto = ?', 'i', [$foto['IdFoto']]);
    if ($filas && esFotoPrincipal($foto)) {
        $nuevaPrincipal = consultarFila('SELECT Foto, Alternativo, Titulo FROM Fotos WHERE Anuncio = ? ORDER BY IdFoto LIMIT 1',
                                        'i', [$foto['Anuncio']]);
        ejecutar('UPDATE Anuncios SET FPrincipal = ?, Alternativo = ? WHERE IdAnuncio = ?', 'ssi',
                 [$nuevaPrincipal['Foto'] ?? null, $nuevaPrincipal['Alternativo'] ?? null, $foto['Anuncio']]);
    }
    if ($filas) {
        $ficheroBorrado = borrarFotoAnuncioSiNoSeUsa($foto['Foto']);   // práctica 11
    }
}

$titulo = $filas ? 'Foto eliminada' : 'No se ha eliminado la foto';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <?php if ($filas): ?>
        <h1>Foto eliminada</h1>
        <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Se ha eliminado la
            foto <strong><?= e($foto['Titulo']) ?></strong> del anuncio <strong><?= e($foto['TituloAnuncio']) ?></strong>.</p>
        <p><?= $ficheroBorrado ? 'El fichero de la foto se ha borrado del servidor.'
            : 'El fichero de la foto se conserva porque lo usa otra foto o anuncio.' ?></p>
        <?php if (esFotoPrincipal($foto)): ?>
            <p><?= $nuevaPrincipal ? 'Ahora la foto principal del anuncio es «' . e($nuevaPrincipal['Titulo']) . '».'
                : 'El anuncio se ha quedado sin fotos: añade una para que tenga foto principal.' ?></p>
        <?php endif; ?>
        <p><a href="ver-fotos-privada.php?id=<?= (int) $foto['Anuncio'] ?>"><i class="fa-solid fa-images" aria-hidden="true"></i>Volver a las fotos del anuncio</a></p>
    <?php else: ?>
        <h1>No se ha eliminado la foto</h1>
        <p>La foto no existe o no es de uno de tus anuncios.</p>
        <p><a href="mis-anuncios.php">Volver a mis anuncios</a></p>
    <?php endif; ?>
</main>
<?php require_once 'includes/pie.php'; ?>
