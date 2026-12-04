# syntax=docker/dockerfile:1.19
#
# OpenTHC Pub Docker Image
#

FROM openthc/web:debian-13

#
# Environment
ENV OPENTHC_SERVICE="pub"

#
# Install
# RUN git clone https://github.com/openthc/pub.git /opt/openthc/pub \
COPY --exclude=docker/ ./ /opt/openthc/pub
RUN /opt/openthc/pub/make.sh

#
# Configure
COPY ./docker/Caddyfile     /etc/caddy/Caddyfile
COPY ./docker/xdebug.ini    /etc/php/8.4/mods-available/xdebug.ini
COPY ./docker/init.sh       /init.sh
COPY ./docker/init.php      /opt/openthc/pub/docker/init.php

#
# Volumes
VOLUME [ "/opt/openthc/gfs" ]

#
# Ports
EXPOSE 80

#
# Go!
CMD [ "/init.sh" ]
