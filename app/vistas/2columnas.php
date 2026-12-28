<?php
// >>> Mostrar el archivo con textos y rutas seguros, incluso si falta una foto.
if ($result2 = mysqli_query($conn, $phpnoticia1)):
    if (mysqli_num_rows($result2) >= 1): ?>
        <div class="contenedor-dos-columnas">
        <?php while ($row = mysqli_fetch_array($result2)):
            $id = (int) $row['Idnoticia'];
            $res_f = mysqli_query($conn, "SELECT * FROM FotosP WHERE Idnoticia=$id ORDER BY IdFoto LIMIT 1");
            $foto = mysqli_fetch_array($res_f);
            $url = urlMedioObra($foto['Foton'] ?? null);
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
        <?php endwhile; ?>
        </div>
    <?php endif;
endif;
