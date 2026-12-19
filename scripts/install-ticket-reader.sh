#!/bin/sh
# One-time installation. Keep all processing libraries and OCR data on this site.
set -eu
cd "$(dirname "$0")/.."
dir=public/js/ticket-reader-v1
mkdir -p "$dir"
tmp=$(mktemp -d)
trap 'rm -rf "$tmp"' EXIT
fetch() {
    url="$1"; name="$2"; digest="$3"
    if echo "$digest  $dir/$name" | sha256sum -c - >/dev/null 2>&1; then return; fi
    curl --proto '=https' -fsSL --retry 2 --max-time 120 "$url" -o "$tmp/$name"
    echo "$digest  $tmp/$name" | sha256sum -c -
    chmod 644 "$tmp/$name"
    mv "$tmp/$name" "$dir/$name"
}
fetch https://unpkg.com/pdfjs-dist@5.6.205/legacy/build/pdf.min.mjs pdf.js 0d29c4871eff0b72f3896825f2673ddf7dfbccf815a7095a5d14f5aa68fab0e5
fetch https://unpkg.com/pdfjs-dist@5.6.205/legacy/build/pdf.worker.min.mjs pdf.worker.js 7fc442c268d107d656755252cf38c422a88e825b7f0caaac6a5f58364dff4179
fetch https://unpkg.com/pdfjs-dist@5.6.205/LICENSE pdf-license.txt 0d542e0c8804e39aa7f37eb00da5a762149dc682d7829451287e11b938e94594
fetch https://unpkg.com/tesseract.js@7.0.0/dist/tesseract.esm.min.js ocr.js 64871d76c75609fd5413b88a8171e2ef40deedd77d5875ba23df104b2d05eb29
fetch https://unpkg.com/tesseract.js@7.0.0/dist/worker.min.js worker.min.js 576b7df7e3393e137e51849357c9adb53fe7ac1bb69bfa06cf3d61520f182c6d
fetch https://unpkg.com/tesseract.js@7.0.0/LICENSE.md ocr-license.txt b40930bbcf80744c86c46a12bc9da056641d722716c378f5659b9e555ef833e1
fetch https://unpkg.com/tesseract.js@7.0.0/dist/worker.min.js.LICENSE.txt worker.min.js.LICENSE.txt 45f54171aeaa1d10c0c1a66f374b7bba1f02472b1487fbe892eec04f840002ac
fetch https://unpkg.com/tesseract.js@7.0.0/dist/tesseract.min.js.LICENSE.txt tesseract.min.js.LICENSE.txt cdf963ced7d25a0f98901a547647b4d6e2dbe0197fd78c87a059a87b0e542fe2
fetch https://unpkg.com/tesseract.js-core@7.0.0/tesseract-core-lstm.js tesseract-core-lstm.js 6510efc4e8b45c5465df30679b9911ffe0071cd2ee982fa064e6f5136ef2de85
fetch https://unpkg.com/tesseract.js-core@7.0.0/tesseract-core-lstm.wasm tesseract-core-lstm.wasm 66b17df6e20c5329a17ffa9c202a47eaa3e32500b253d4c7f38e7f2bc01457c3
fetch https://unpkg.com/tesseract.js-core@7.0.0/LICENSE core-license.txt c6596eb7be8581c18be736c846fb9173b69eccf6ef94c5135893ec56bd92ba08
fetch https://raw.githubusercontent.com/tesseract-ocr/tessdata_fast/4.1.0/eng.traineddata eng.traineddata 7d4322bd2a7749724879683fc3912cb542f19906c83bcc1a52132556427170b2
echo 'Ticket reader installed.'
