# # Stage 1: Build the Vue application
# FROM node:20-alpine AS build-stage

# WORKDIR /app

# # Copy package files and install dependencies
# COPY package*.json ./
# RUN npm install

# # Copy source code and build for production
# COPY . .
# RUN npm run build

# # Stage 2: Serve using Nginx for local testing
# FROM nginx:alpine AS production-stage

# # Copy custom Nginx configuration if needed, or use default public dir
# COPY --from=build-stage /app/dist /usr/share/nginx/html

# # Copy custom Nginx config for Vue Router SPA fallback
# RUN echo $'server {\n\
#     listen 80;\n\
#     location / {\n\
#         root /usr/share/nginx/html;\n\
#         index index.html;\n\
#         try_files $uri $uri/ /index.html;\n\
#     }\n\
# }' > /etc/nginx/conf.d/default.conf

# EXPOSE 80

# CMD ["nginx", "-g", "daemon off;"]


# ==========================================
# Stage 1: Build Vue application
# ==========================================
FROM node:20-alpine AS build-stage

WORKDIR /app

# Install dependencies
COPY package*.json ./
RUN npm ci

# Copy Vue project
COPY . .

# Build production files
RUN npm run build


# ==========================================
# Stage 2: Nginx production server
# ==========================================
FROM nginx:alpine AS production-stage

# Copy Vue dist into nginx
COPY --from=build-stage /app/dist /usr/share/nginx/html

# Vue Router SPA configuration
RUN printf '%s\n' \
'server {' \
'    listen 80;' \
'    server_name _;' \
'' \
'    root /usr/share/nginx/html;' \
'    index index.html;' \
'' \
'    gzip on;' \
'    gzip_vary on;' \
'    gzip_min_length 1024;' \
'    gzip_types text/plain text/css application/json application/javascript application/xml image/svg+xml;' \
'' \
'    # Vite content-hashed bundles can be cached forever.' \
'    location /assets/ {' \
'        add_header Cache-Control "public, max-age=31536000, immutable";' \
'        try_files $uri =404;' \
'    }' \
'' \
'    # Always revalidate the HTML entry so new deployments are picked up.' \
'    location = /index.html {' \
'        add_header Cache-Control "no-cache";' \
'    }' \
'' \
'    location / {' \
'        try_files $uri $uri/ /index.html;' \
'    }' \
'}' \
> /etc/nginx/conf.d/default.conf

EXPOSE 80

CMD ["nginx", "-g", "daemon off;"]


# ==========================================
# Stage 3: Export dist
# docker location: Note the trailing slash on /app/dist/
# The destination/local machine location is / (means root)
# ==========================================
FROM scratch AS export-stage

COPY --from=build-stage /app/dist/ /