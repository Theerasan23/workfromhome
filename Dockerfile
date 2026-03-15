FROM php:8.2-apache
RUN docker-php-ext-install mysqli
RUN a2enmod rewrite

# Python for PDF generation
RUN apt-get update && apt-get install -y python3 python3-pip --no-install-recommends \
    && pip3 install reportlab pypdf --break-system-packages --quiet \
    && rm -rf /var/lib/apt/lists/*
