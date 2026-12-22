<?php

namespace App\Services;

class VietQrService
{
    public function buildPayload(string $bin, string $account, ?int $amount, string $content): string
    {
        if (! preg_match('/^\d{6}$/', $bin)) {
            throw new \DomainException('Mã ngân hàng phải gồm 6 chữ số.');
        }
        if (! preg_match('/^\d{6,19}$/', $account)) {
            throw new \DomainException('Số tài khoản phải gồm 6 đến 19 chữ số.');
        }
        if ($amount !== null && ($amount < 1 || $amount > 9999999999)) {
            throw new \DomainException('Số tiền QR phải từ 1 đến 9.999.999.999 đồng.');
        }

        $normalizedContent = $this->normalizeContent($content);
        $accountInfo = $this->tlv('00', $bin) . $this->tlv('01', $account);
        $merchantInfo = $this->tlv('00', 'A000000727')
            . $this->tlv('01', $accountInfo)
            . $this->tlv('02', 'QRIBFTTA');
        $payload = $this->tlv('00', '01')
            . $this->tlv('01', $amount === null ? '11' : '12')
            . $this->tlv('38', $merchantInfo)
            . $this->tlv('53', '704');

        if ($amount !== null) {
            $payload .= $this->tlv('54', (string) $amount);
        }

        $payload .= $this->tlv('58', 'VN')
            . $this->tlv('62', $this->tlv('08', $normalizedContent))
            . '6304';

        return $payload . strtoupper(sprintf('%04X', $this->crc16CcittFalse($payload)));
    }

    public static function transliterateVietnamese(string $value): string
    {
        if (preg_match('//u', $value) !== 1) {
            throw new \DomainException('Nội dung tiếng Việt không hợp lệ.');
        }

        $groups = [
            'a' => 'áàảãạăắằẳẵặâấầẩẫậ',
            'A' => 'ÁÀẢÃẠĂẮẰẲẴẶÂẤẦẨẪẬ',
            'e' => 'éèẻẽẹêếềểễệ',
            'E' => 'ÉÈẺẼẸÊẾỀỂỄỆ',
            'i' => 'íìỉĩị',
            'I' => 'ÍÌỈĨỊ',
            'o' => 'óòỏõọôốồổỗộơớờởỡợ',
            'O' => 'ÓÒỎÕỌÔỐỒỔỖỘƠỚỜỞỠỢ',
            'u' => 'úùủũụưứừửữự',
            'U' => 'ÚÙỦŨỤƯỨỪỬỮỰ',
            'y' => 'ýỳỷỹỵ',
            'Y' => 'ÝỲỶỸỴ',
            'D' => 'Đ',
            'd' => 'đ',
        ];
        $map = [];
        foreach ($groups as $ascii => $characters) {
            $characters = preg_split('//u', $characters, -1, PREG_SPLIT_NO_EMPTY);
            foreach ($characters as $character) {
                $map[$character] = $ascii;
            }
        }

        return strtr($value, $map);
    }

    private function normalizeContent(string $content): string
    {
        $ascii = self::transliterateVietnamese($content);
        $normalized = strtoupper((string) preg_replace('/[^A-Za-z0-9]/', '', $ascii));
        if ($normalized === '') {
            throw new \DomainException('Nội dung chuyển khoản phải có chữ hoặc số.');
        }
        if (strlen($normalized) > 25) {
            throw new \DomainException('Nội dung chuyển khoản không được vượt quá 25 ký tự.');
        }

        return $normalized;
    }

    private function tlv(string $tag, string $value): string
    {
        $length = strlen($value);
        if ($length > 99) {
            throw new \LengthException('Trường QR vượt quá độ dài cho phép.');
        }

        return $tag . str_pad((string) $length, 2, '0', STR_PAD_LEFT) . $value;
    }

    private function crc16CcittFalse(string $input): int
    {
        $crc = 0xFFFF;
        $length = strlen($input);

        for ($index = 0; $index < $length; $index++) {
            $crc ^= ord($input[$index]) << 8;
            for ($bit = 0; $bit < 8; $bit++) {
                $crc = ($crc & 0x8000) !== 0
                    ? (($crc << 1) ^ 0x1021) & 0xFFFF
                    : ($crc << 1) & 0xFFFF;
            }
        }

        return $crc;
    }
}
