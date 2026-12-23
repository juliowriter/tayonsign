#!/bin/bash
# Creates the TayonSign document-sealing CA and the sealing certificate (PAdES) in $1 (default /etc/simplesign).
# Run once per environment as root. Re-running refuses to overwrite existing keys.
# Later upgrade path: replace seal-cert.pem/seal-key.pem with an Adobe AATL document-signing certificate.
set -euo pipefail
DIR="${1:-/etc/simplesign}"
LABEL="${2:-TayonSign}"
ORG="${SEAL_ORG:-Tayon}"                                  # certificate organization (O=)
CONTACT="${SEAL_CONTACT:-sign-notifications@tayon.app}"   # contact email in the seal certificate
COUNTRY="${SEAL_COUNTRY:-US}"
mkdir -p "$DIR"; cd "$DIR"
if [ -f seal-key.pem ]; then echo "seal-key.pem already exists in $DIR, refusing to overwrite" >&2; exit 1; fi
umask 077
openssl req -x509 -newkey rsa:4096 -sha256 -days 7300 -nodes -keyout ca-key.pem -out ca-cert.pem \
  -subj "/C=${COUNTRY}/O=${ORG}/OU=${LABEL}/CN=${LABEL} Document Sealing Root CA" \
  -addext "basicConstraints=critical,CA:TRUE,pathlen:0" -addext "keyUsage=critical,keyCertSign,cRLSign"
openssl req -newkey rsa:3072 -sha256 -nodes -keyout seal-key.pem -out seal.csr \
  -subj "/C=${COUNTRY}/O=${ORG}/OU=${LABEL}/CN=${LABEL} Document Seal/emailAddress=${CONTACT}"
cat > seal.ext <<X
basicConstraints=critical,CA:FALSE
keyUsage=critical,digitalSignature,nonRepudiation
extendedKeyUsage=1.3.6.1.4.1.311.10.3.12,1.2.840.113583.1.1.5,emailProtection
subjectKeyIdentifier=hash
authorityKeyIdentifier=keyid
X
openssl x509 -req -in seal.csr -CA ca-cert.pem -CAkey ca-key.pem -CAcreateserial -days 3650 -sha256 -extfile seal.ext -out seal-cert.pem
rm -f seal.csr seal.ext
chown root:nginx "$DIR" seal-key.pem seal-cert.pem ca-cert.pem; chmod 750 "$DIR"; chmod 640 seal-key.pem; chmod 644 seal-cert.pem ca-cert.pem
chmod 600 ca-key.pem
echo "Created in $DIR. Move ca-key.pem OFFLINE (it is only needed to issue a new seal certificate)."
openssl x509 -in seal-cert.pem -noout -subject -fingerprint -sha256
