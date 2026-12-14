<?php
/*
 * PRÁCTICA 10 - Respuesta a "Modificar anuncio": comprueba que el anuncio es del usuario, valida los
 * datos con el MISMO filtrado que al crear (validarAnuncio()) y hace el UPDATE.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/validacion-anuncio.php';
require_once 'includes/anuncios.php';
requerirPost('mis-anuncios.php');

$idAnuncio = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$antes = $idAnuncio === false ? null : anuncioDelUsuario($idAnuncio);
if ($antes === null) {
    guardarFlash('aviso', 'El anuncio que querías modificar no existe o no es tuyo.');
    redirigir('mis-anuncios.php');
}
comprobarCSRF('modificar-anuncio.php?id=' . $idAnuncio);

[$errores, $d] = validarAnuncio($_POST);
if ($errores) {
    guardarFlash('anuncio', ['id' => $idAnuncio, 'errores' => $errores, 'datos' => valoresEscritosAnuncio($_POST)]);
    redirigir('modificar-anuncio.php', ['id' => $idAnuncio]);
}

[$filas] = ejecutar(
    'UPDATE Anuncios SET TAnuncio = ?, TVivienda = ?, Titulo = ?, Precio = ?, Texto = ?, Ciudad = ?, Pais = ?,
            Superficie = ?, NHabitaciones = ?, NBanyos = ?, Planta = ?, Anyo = ?
      WHERE IdAnuncio = ? AND Usuario = ?',
    'iisdssidiiiiii',
    [$d['tanuncio'], $d['tvivienda'], $d['titulo'], $d['precio'], $d['texto'], $d['ciudad'], $d['pais'],
     $d['superficie'], $d['habitaciones'], $d['banos'], $d['planta'], $d['anio'], $idAnuncio, idUsuarioActual()]
);
$anuncio = anuncioDelUsuario($idAnuncio);

$titulo = 'Anuncio modificado';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1><?= $filas > 0 ? 'Anuncio modificado' : 'No había nada que cambiar' ?></h1>
    <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>
        <?= $filas > 0 ? 'Se han guardado los cambios del anuncio.' : 'Los datos enviados eran iguales a los que ya tenía el anuncio.' ?></p>
    <?php resumenAnuncio($anuncio, 'ver-anuncio.php?id=' . $idAnuncio); ?>
    <p><a href="ver-anuncio.php?id=<?= $idAnuncio ?>"><i class="fa-solid fa-eye" aria-hidden="true"></i>Ver el anuncio</a> ·
        <a href="modificar-anuncio.php?id=<?= $idAnuncio ?>">Volver a modificarlo</a> ·
        <a href="mis-anuncios.php">Mis anuncios</a></p>
</main>
<?php require_once 'includes/pie.php'; ?>
