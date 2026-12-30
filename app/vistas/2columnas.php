<?php
// >>> Presentar las noticias de archivo con imágenes ya cargadas en portada.
if ($noticiasArchivo): ?>
        <div class="contenedor-dos-columnas">
        <?php foreach ($noticiasArchivo as $row):
            $id = (int) $row['Idnoticia'];
            $url = urlMedioObra($fotosPrincipales[$id] ?? null);
            $id_e = urlencode(base64_encode((string) $id));
            $resumen = mb_substr(strip_tags($row['Texto']), 0, 100, 'UTF-8') . '...';
        ?>
            <div class="item-lista-dos">
                <a href="mostrarnoticia.php?id=<?= $id_e ?>" class="enlace-noticia">
                    <div class="mini-foto">
                        <?php if ($url !== null): ?>
                            <img src="<?= escaparPortal($url) ?>" alt="thumb" loading="lazy">
                        <?php else: ?>
                            <span>Sin imagen</span>
                        <?php endif; ?>
                    </div>
                    <div class="mini-texto">
                        <h4><?= escaparPortal($row['Titulo']) ?></h4>
                        <p><?= escaparPortal($resumen) ?></p>
                    </div>
                </a>
            </div>
        <?php endforeach; ?>
        </div>
    <?php
endif;
