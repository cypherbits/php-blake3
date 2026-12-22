ARG BASE_IMAGE=ubuntu:24.04
FROM ${BASE_IMAGE}
LABEL authors="cypherbits"
ENV LC_ALL=C.UTF-8
# Install PHP 8.6 and its development headers from the ondrej/php PPA
RUN apt-get update -y \
    && apt-get install -y software-properties-common \
    && add-apt-repository -y ppa:ondrej/php \
    && apt-get update -y \
    && apt-get install -y php8.6 php8.6-cli php8.6-dev
COPY . /making
RUN cd /making && phpize && ./configure --enable-blake3 && make && make install
CMD bash
