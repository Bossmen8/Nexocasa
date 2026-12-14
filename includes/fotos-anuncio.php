<?php

$enlaceAnuncio = $anuncio ? (($privada ? 'ver-anuncio.php' : 'detalle-anuncio.php') . '?id=' . $anuncio['id']) : '';
?>
<main id="contenido">
    <?php if (!$anuncio): ?>
        <h1>Anuncio no encontrado</h1>
        <p>El anuncio que buscas no existe<?= $privada ? ' o no es tuyo' : '' ?>.</p>
        <p><a href="<?= $privada ? 'mis-anuncios.php' : 'index.php' ?>">Volver</a></p>
    <?php else: ?>
        <h1>Fotos del anuncio</h1>
        <?php resumenAnuncio($anuncio, $enlaceAnuncio); ?>
        <h2>Este anuncio tiene <?= count($anuncio['fotos']) ?> foto<?= count($anuncio['fotos']) === 1 ? '' : 's' ?></h2>
        <?php if (!$anuncio['fotos']): ?>
            <p>Todavía no se ha añadido ninguna foto a este anuncio.</p>
        <?php else: ?>
            <ul class="galeria">
                <?php foreach ($anuncio['fotos'] as $foto): ?>
                    <li>
                        <figure>
                            <img src="<?= e($foto['src']) ?>" alt="<?= e($foto['alt']) ?>" width="320">
                            <figcaption><?= e($foto['titulo']) ?>
                                <?php if ($foto['src'] === $anuncio['foto'] && $foto['alt'] === $anuncio['altFoto']): ?>
                                    <small>(foto principal)</small>
                                <?php endif; ?>
                            </figcaption>
                        </figure>
                        <?php if ($privada): ?>
                            <p><a href="eliminar-foto.php?id=<?= (int) $foto['id'] ?>"><i class="fa-solid fa-trash"
                                        aria-hidden="true"></i>Eliminar esta foto</a></p>
                        <?php endif; ?>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
        <p>
            <a href="<?= e($enlaceAnuncio) ?>"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i>Volver al
                anuncio</a>
            <?php if ($privada): ?>
                · <a href="anadir-foto.php?anuncio=<?= (int) $anuncio['id'] ?>"><i class="fa-solid fa-camera"
                        aria-hidden="true"></i>Añadir una foto</a>
            <?php endif; ?>
        </p>
    <?php endif; ?>
</main>