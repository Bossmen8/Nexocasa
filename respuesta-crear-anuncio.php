<?php
/*
 * PRÁCTICA 10 - Respuesta a "Crear anuncio": valida los datos (validarAnuncio(), el mismo filtrado que al
 * modificar) e INSERTA el anuncio para el usuario de la sesión. Después invita a añadir la primera foto.
 * El anuncio se crea sin foto principal (FPrincipal y Alternativo a NULL): la primera foto que se
 * añada pasará a ser la principal.
 */
require_once 'includes/funciones.php';
requerirAcceso();
require_once 'includes/validacion-anuncio.php';
require_once 'includes/anuncios.php';
requerirPost('crear-anuncio.php');
comprobarCSRF('crear-anuncio.php');

[$errores, $d] = validarAnuncio($_POST);
if ($errores) {
    guardarFlash('anuncio', ['errores' => $errores, 'datos' => valoresEscritosAnuncio($_POST)]);
    redirigir('crear-anuncio.php');
}

[, $idAnuncio] = ejecutar(
    'INSERT INTO Anuncios (TAnuncio, TVivienda, Titulo, Precio, Texto, Ciudad, Pais, Superficie,
                           NHabitaciones, NBanyos, Planta, Anyo, Usuario)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
    'iisdssidiiiii',
    [$d['tanuncio'], $d['tvivienda'], $d['titulo'], $d['precio'], $d['texto'], $d['ciudad'], $d['pais'],
     $d['superficie'], $d['habitaciones'], $d['banos'], $d['planta'], $d['anio'], idUsuarioActual()]
);
$anuncio = anuncioDelUsuario($idAnuncio);

$titulo = 'Anuncio creado';
$zona = 'privada';
require_once 'includes/cabecera.php';
require_once 'includes/inicio.php';
?>
<main id="contenido">
    <h1>Anuncio creado</h1>
    <p class="aviso" role="status"><i class="fa-solid fa-circle-check" aria-hidden="true"></i>Se ha publicado tu
        anuncio <strong><?= e($anuncio['titulo']) ?></strong>.</p>
    <?php resumenAnuncio($anuncio, 'ver-anuncio.php?id=' . $idAnuncio); ?>
    <section class="conBorde invitacion">
        <h2><i class="fa-solid fa-camera" aria-hidden="true"></i>Ahora, añade su primera foto</h2>
        <p>Los anuncios con fotos reciben muchas más visitas. La primera foto que añadas será la foto principal
            del anuncio.</p>
        <p><a class="boton" href="anadir-foto.php?anuncio=<?= $idAnuncio ?>"><i class="fa-solid fa-camera"
                    aria-hidden="true"></i>Añadir la primera foto</a>
            <a class="boton secundario" href="ver-anuncio.php?id=<?= $idAnuncio ?>">Más tarde</a></p>
    </section>
</main>
<?php require_once 'includes/pie.php'; ?>
