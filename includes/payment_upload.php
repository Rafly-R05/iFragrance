<?php
require_once __DIR__ . '/core.php';

function payment_proof_max_bytes(): int {
    return max(1024, (int)cfg('payment.proof_max_bytes', 2097152));
}

/** Validate and store an image under a private, non-public storage directory. */
function save_payment_proof(array $upload): array {
    if (($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        $message = match ((int)($upload['error'] ?? UPLOAD_ERR_NO_FILE)) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran bukti pembayaran melebihi batas.',
            UPLOAD_ERR_NO_FILE => 'Unggah bukti pembayaran terlebih dahulu.',
            default => 'Bukti pembayaran gagal diunggah. Silakan coba lagi.',
        };
        throw new DomainException($message);
    }

    $tmp = (string)($upload['tmp_name'] ?? '');
    $size = (int)($upload['size'] ?? 0);
    if ($tmp === '' || !is_uploaded_file($tmp) || $size < 1) {
        throw new DomainException('Berkas bukti pembayaran tidak valid.');
    }
    if ($size > payment_proof_max_bytes()) {
        throw new DomainException('Ukuran bukti pembayaran maksimal ' . number_format(payment_proof_max_bytes() / 1048576, 0) . ' MB.');
    }

    $info = @getimagesize($tmp);
    $mime = is_array($info) ? (string)($info['mime'] ?? '') : '';
    $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($types[$mime])) {
        throw new DomainException('Format bukti harus JPG, PNG, atau WEBP.');
    }
    $width = (int)($info[0] ?? 0);
    $height = (int)($info[1] ?? 0);
    if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000 || $width * $height > 40000000) {
        throw new DomainException('Dimensi gambar bukti pembayaran tidak wajar.');
    }

    $dir = ROOT . '/storage/payment-proofs';
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('Penyimpanan bukti pembayaran tidak tersedia.');
    }
    $name = bin2hex(random_bytes(20)) . '.' . $types[$mime];
    if (!move_uploaded_file($tmp, $dir . '/' . $name)) {
        throw new RuntimeException('Bukti pembayaran tidak dapat disimpan.');
    }
    @chmod($dir . '/' . $name, 0640);
    return ['name' => $name, 'mime' => $mime, 'path' => $dir . '/' . $name];
}

/** Return only a path with the private proof filename format, or null. */
function payment_proof_path(string $name): ?string {
    if (!preg_match('/\A[a-f0-9]{40}\.(?:jpg|png|webp)\z/', $name)) return null;
    $dir = realpath(ROOT . '/storage/payment-proofs');
    $path = realpath(ROOT . '/storage/payment-proofs/' . $name);
    if (!$dir || !$path || !str_starts_with($path, $dir . DIRECTORY_SEPARATOR) || !is_file($path)) return null;
    return $path;
}

function delete_payment_proof(string $name): void {
    $path = payment_proof_path($name);
    if ($path) @unlink($path);
}
