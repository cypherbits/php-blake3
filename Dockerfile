ARG BASE_IMAGE=ubuntu:24.04
FROM ${BASE_IMAGE}

ARG PHP_VERSION=8.6

LABEL authors="cypherbits"
ENV DEBIAN_FRONTEND=noninteractive
ENV LC_ALL=C.UTF-8

# Install PHP and its development headers from the ondrej/php PPA
RUN apt-get update -y \
    && apt-get install -y --no-install-recommends \
        ca-certificates \
        software-properties-common \
        build-essential \
        autoconf \
        automake \
        libtool \
        pkg-config \
    && add-apt-repository -y ppa:ondrej/php \
    && apt-get update -y \
    && apt-get install -y --no-install-recommends \
        php${PHP_VERSION} \
        php${PHP_VERSION}-cli \
        php${PHP_VERSION}-dev \
    && rm -rf /var/lib/apt/lists/*

COPY . /making
RUN cd /making \
    && phpize${PHP_VERSION} \
    && ./configure --enable-blake3 --with-php-config="$(command -v php-config${PHP_VERSION})" \
    && make -j"$(nproc)" \
    && make install

CMD ["bash"]
