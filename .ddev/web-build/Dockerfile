# TYPO3 llama a setlocale() con el locale POSIX del sitio (es_PE.UTF-8).
# La imagen base de DDEV no incluye es_PE; sin este locale PHP-FPM registra
# "Locale es_PE.UTF-8 and es_PE not found". Se aplica en el siguiente
# `ddev utility rebuild -s web`. En un contenedor ya creado, generar el
# locale y recargar PHP-FPM (kill -USR2 al master) basta, sin recrearlo.
RUN grep -qxF 'es_PE.UTF-8 UTF-8' /etc/locale.gen || echo 'es_PE.UTF-8 UTF-8' >> /etc/locale.gen \
    && locale-gen es_PE.UTF-8
