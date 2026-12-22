<?php

require dirname(__DIR__, 2) . DIRECTORY_SEPARATOR . 'scr' . DIRECTORY_SEPARATOR . 'app' . DIRECTORY_SEPARATOR . 'Services' . DIRECTORY_SEPARATOR . 'VietQrService.php';

function independentCrc16(string $value): string
{
    $crc = 0xFFFF;
    for ($index = 0, $length = strlen($value); $index < $length; $index++) {
        $crc ^= ord($value[$index]) << 8;
        for ($bit = 0; $bit < 8; $bit++) {
            $crc = ($crc & 0x8000) !== 0
                ? (($crc << 1) ^ 0x1021) & 0xFFFF
                : ($crc << 1) & 0xFFFF;
        }
    }

    return strtoupper(sprintf('%04X', $crc));
}

function parseTlv(string $input): array
{
    $fields = [];
    for ($offset = 0, $size = strlen($input); $offset < $size;) {
        if ($offset + 4 > $size) {
            throw new RuntimeException('TLV thiếu header.');
        }
        $tag = substr($input, $offset, 2);
        $lengthText = substr($input, $offset + 2, 2);
        if (! ctype_digit($lengthText)) {
            throw new RuntimeException('TLV có độ dài không phải số.');
        }
        $length = (int) $lengthText;
        $offset += 4;
        if ($offset + $length > $size) {
            throw new RuntimeException('TLV vượt quá dữ liệu.');
        }
        $fields[$tag] = substr($input, $offset, $length);
        $offset += $length;
    }

    return $fields;
}

if (independentCrc16('123456789') !== '29B1') {
    throw new RuntimeException('CRC test vector 123456789 thất bại.');
}

$cases = [
    // Chỉ là dữ liệu thử thuật toán, không phải tài khoản.
    [
        '970436', '1234567890', 140000, 'BK20261124001',
        '00020101021238540010A00000072701240006970436011012345678900208QRIBFTTA530370454061400005802VN62170813BK202611240016304514C',
    ],
    [
        '970436', '1234567890', 60000, 'BK20261125001',
        '00020101021238540010A00000072701240006970436011012345678900208QRIBFTTA53037045405600005802VN62170813BK202611250016304DDE6',
    ],
    [
        '970403', '0123456789', null, 'BK20261124001',
        '00020101021138540010A00000072701240006970403011001234567890208QRIBFTTA53037045802VN62170813BK202611240016304FBA3',
    ],
];

$service = new App\Services\VietQrService();
foreach ($cases as $index => [$bin, $account, $amount, $content, $expected]) {
    $payload = $service->buildPayload($bin, $account, $amount, $content);
    if ($payload !== $expected) {
        throw new RuntimeException('Vector ' . ($index + 1) . ' không khớp.');
    }

    $fields = parseTlv($payload);
    $expectedTags = $amount === null
        ? ['00', '01', '38', '53', '58', '62', '63']
        : ['00', '01', '38', '53', '54', '58', '62', '63'];
    $actualTags = array_map(
        static fn (int|string $tag): string => str_pad((string) $tag, 2, '0', STR_PAD_LEFT),
        array_keys($fields)
    );
    if ($actualTags !== $expectedTags) {
        throw new RuntimeException('Thứ tự tag top-level sai ở vector ' . ($index + 1) . '.');
    }
    if ($fields['63'] !== independentCrc16(substr($payload, 0, -4))) {
        throw new RuntimeException('CRC TLV sai ở vector ' . ($index + 1) . '.');
    }

    $merchant = parseTlv($fields['38']);
    $accountInfo = parseTlv($merchant['01']);
    $additional = parseTlv($fields['62']);
    if ($merchant['00'] !== 'A000000727'
        || $accountInfo !== ['00' => $bin, '01' => $account]
        || $merchant['02'] !== 'QRIBFTTA'
        || $additional['08'] !== $content) {
        throw new RuntimeException('Trường lồng nhau sai ở vector ' . ($index + 1) . '.');
    }

    echo 'Vector ' . ($index + 1) . ': OK; trường TLV và CRC độc lập: OK' . PHP_EOL;
}

$accented = $service->buildPayload('970403', '0123456789', null, "\u{0110}ơn đặt sân Ánh");
$accentedFields = parseTlv($accented);
$accentedAdditional = parseTlv($accentedFields['62']);
if ($accentedAdditional['08'] !== 'DONDATSANANH') {
    throw new RuntimeException('Chuẩn hóa nội dung có dấu thất bại: ' . $accentedAdditional['08']);
}
echo 'Chuẩn hóa nội dung tiếng Việt không dấu: OK' . PHP_EOL;

$invalidCases = [
    ['97043', '1234567890', 1, 'BK20261124001'],
    ['970436', '12345', 1, 'BK20261124001'],
    ['970436', '1234567890', 0, 'BK20261124001'],
    ['970436', '1234567890', 1, '12345678901234567890123456'],
    ['970436', '1234567890', 1, '---'],
];
foreach ($invalidCases as $invalidCase) {
    try {
        $service->buildPayload(...$invalidCase);
    } catch (DomainException $exception) {
        if (preg_match('/[\p{L}]/u', $exception->getMessage()) !== 1) {
            throw new RuntimeException('Thông báo lỗi không phải tiếng Việt.');
        }
        continue;
    }
    throw new RuntimeException('Đầu vào không hợp lệ không phát sinh ngoại lệ.');
}
echo 'Từ chối đầu vào sai với thông báo tiếng Việt: OK' . PHP_EOL;

echo 'CRC-16/CCITT-FALSE 123456789: 29B1' . PHP_EOL;
