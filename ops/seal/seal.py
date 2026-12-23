#!/usr/bin/env python3
"""
TayonSign PAdES sealing (pyHanko). Called by App\\Services\\Sealer through the venv python.

  seal.py sign     <in.pdf> <out.pdf> --dir /etc/simplesign --tsa URL [--tsa URL2 ...] [--reason ..] [--location ..] [--name ..]
  seal.py validate <in.pdf> --dir /etc/simplesign

Prints one JSON object on stdout. Exit code 0 on success, 2 on a handled failure (JSON has "error").
The seal is PAdES B-T: the document-seal certificate plus an RFC 3161 timestamp from the first
time-stamping authority that answers. Without any TSA answering, sealing fails (no silent B-B).
"""
import argparse
import json
import logging
import os
import sys


def out(obj, code=0):
    sys.stdout.write(json.dumps(obj, default=str))
    sys.stdout.flush()
    sys.exit(code)


def do_sign(a):
    from pyhanko.sign import signers, timestamps, fields
    from pyhanko.sign.signers.pdf_signer import PdfSignatureMetadata, PdfSigner
    from pyhanko.pdf_utils.incremental_writer import IncrementalPdfFileWriter
    from pyhanko.sign.fields import SigSeedSubFilter

    signer = signers.SimpleSigner.load(
        os.path.join(a.dir, 'seal-key.pem'),
        os.path.join(a.dir, 'seal-cert.pem'),
        ca_chain_files=(os.path.join(a.dir, 'ca-cert.pem'),),
        key_passphrase=None,
    )
    errors = []
    for url in a.tsa:
        try:
            tsa = timestamps.HTTPTimeStamper(url, timeout=20)
            meta = PdfSignatureMetadata(
                field_name='SimpleSignSeal',
                md_algorithm='sha256',
                subfilter=SigSeedSubFilter.PADES,
                reason=a.reason,
                location=a.location,
                name=a.name,
                contact_info=a.contact,
            )
            with open(a.input, 'rb') as inf:
                w = IncrementalPdfFileWriter(inf, strict=False)
                fields.append_signature_field(w, fields.SigFieldSpec(sig_field_name='SimpleSignSeal'))
                pdf_signer = PdfSigner(meta, signer=signer, timestamper=tsa)
                tmp = a.output + '.part'
                with open(tmp, 'wb') as outf:
                    pdf_signer.sign_pdf(w, output=outf)
            os.replace(tmp, a.output)
            info = summarize(a.output, a.dir)
            info['tsa_url'] = url
            info['tsa_errors'] = errors
            out(info)
        except Exception as e:  # try the next TSA
            errors.append({'tsa': url, 'error': '%s: %s' % (type(e).__name__, e)})
            try:
                os.remove(a.output + '.part')
            except OSError:
                pass
    out({'ok': False, 'error': 'no time-stamping authority answered', 'tsa_errors': errors}, 2)


def summarize(path, cert_dir):
    from pyhanko.pdf_utils.reader import PdfFileReader
    from pyhanko.sign.validation import validate_pdf_signature
    from pyhanko_certvalidator import ValidationContext
    from pyhanko.keys import load_cert_from_pemder

    import glob
    # system trust store (for the TSA chain) + our sealing CA and any earlier (legacy) CAs,
    # so documents sealed before a certificate change keep validating
    roots = [load_cert_from_pemder(p) for p in sorted(glob.glob(os.path.join(cert_dir, 'ca-cert*.pem')))]
    vc = ValidationContext(extra_trust_roots=roots, allow_fetching=True, revocation_mode='soft-fail')
    with open(path, 'rb') as f:
        r = PdfFileReader(f, strict=False)
        sigs = r.embedded_signatures
        if not sigs:
            return {'ok': False, 'signed': False, 'error': 'no signature found'}
        sig = sigs[-1]
        st = validate_pdf_signature(sig, vc)
        cert = sig.signer_cert
        ts = st.timestamp_validity
        from pyhanko.sign.validation.status import SignatureCoverageLevel
        whole = st.coverage == SignatureCoverageLevel.ENTIRE_FILE
        return {
            # ok = cryptographically intact AND nothing was added after the seal
            'ok': bool(st.intact and st.valid and whole),
            'entire_file': bool(whole),
            'signed': True,
            'intact': bool(st.intact),
            'valid': bool(st.valid),
            'trusted': bool(st.trusted),
            'coverage': str(st.coverage),
            'modification_level': str(st.modification_level),
            'signer_subject': cert.subject.human_friendly,
            'signer_sha256': cert.sha256.hex(),
            'signing_time': st.signer_reported_dt.isoformat() if st.signer_reported_dt else None,
            'timestamp': ts.timestamp.isoformat() if ts else None,
            'timestamp_valid': bool(ts.intact and ts.valid) if ts else False,
            'timestamp_tsa': ts.signing_cert.subject.human_friendly if ts else None,
            'signature_count': len(sigs),
        }


def do_validate(a):
    try:
        out(summarize(a.input, a.dir))
    except Exception as e:
        out({'ok': False, 'error': '%s: %s' % (type(e).__name__, e)}, 2)


def main():
    logging.disable(logging.CRITICAL)
    p = argparse.ArgumentParser()
    sub = p.add_subparsers(dest='cmd', required=True)
    s = sub.add_parser('sign')
    s.add_argument('input')
    s.add_argument('output')
    s.add_argument('--dir', required=True)
    s.add_argument('--tsa', action='append', default=[])
    s.add_argument('--reason', default='Sealed by TayonSign: document integrity and completion record')
    s.add_argument('--location', default='sign.tayon.app')
    s.add_argument('--name', default='TayonSign')
    s.add_argument('--contact', default='sign-notifications@tayon.app')
    v = sub.add_parser('validate')
    v.add_argument('input')
    v.add_argument('--dir', required=True)
    a = p.parse_args()
    if a.cmd == 'sign':
        if not a.tsa:
            out({'ok': False, 'error': 'at least one --tsa is required'}, 2)
        try:
            do_sign(a)
        except SystemExit:
            raise
        except Exception as e:
            out({'ok': False, 'error': '%s: %s' % (type(e).__name__, e)}, 2)
    else:
        do_validate(a)


if __name__ == '__main__':
    main()
