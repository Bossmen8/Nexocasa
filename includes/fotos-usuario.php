<?php
/* PRÁCTICA 10 - Una foto de un anuncio del usuario de la sesión (para eliminarla). */
require_once __DIR__ . '/anuncios.php';

/** Foto (con los datos de su anuncio) solo si el anuncio es del usuario de la sesión; si no, null. */
function fotoDelUsuario(?int $idFoto): ?array
{
    if ($idFoto === null) {
        return null;
    }
    return consultarFila(
        'SELECT f.IdFoto, f.Titulo, f.Foto, f.Alternativo, f.Anuncio, a.Titulo AS TituloAnuncio,
                a.FPrincipal, a.Alternativo AS AltPrincipal
           FROM Fotos f JOIN Anuncios a ON a.IdAnuncio = f.Anuncio
          WHERE f.IdFoto = ? AND a.Usuario = ?',
        'ii',
        [$idFoto, idUsuarioActual()]
    );
}

/** true si la foto es la foto principal de su anuncio (mismo fichero y mismo texto alternativo). */
function esFotoPrincipal(array $foto): bool
{
    return $foto['FPrincipal'] === $foto['Foto'] && $foto['AltPrincipal'] === $foto['Alternativo'];
}
