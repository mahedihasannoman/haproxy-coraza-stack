FROM golang:1.23-alpine AS builder
WORKDIR /src
# Install git
RUN apk add --no-cache git
# Clone Coraza SPOA source
RUN git clone https://github.com/corazawaf/coraza-spoa.git .
# Build the binary
RUN go run mage.go build

FROM alpine:latest
WORKDIR /app
# Copy the built binary
COPY --from=builder /src/build/coraza-spoa /usr/local/bin/coraza-spoa
# Copy config files
COPY coraza.yaml /etc/coraza/coraza-spoa.yaml
# Expose SPOA port
EXPOSE 9000
# Run Coraza SPOA
CMD ["/usr/local/bin/coraza-spoa", "-config", "/etc/coraza/coraza-spoa.yaml"]

# Optionally copy custom coraza.yaml rules if you want to customize
# COPY coraza.yaml /etc/coraza/coraza.yaml
