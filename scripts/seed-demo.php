<?php
declare(strict_types=1);
// Demo-only synthetic content. Titles must include 예시. No real clinical claims.
if (getenv('WORDPRESS_TABLE_PREFIX') !== 'dv_'
    || getenv('WP_URL') !== 'https://derma-demo.devfor.link') {
    throw new RuntimeException('Demo seed scope mismatch.');
}
require '/var/www/html/wp-load.php';
add_filter('pre_wp_mail', '__return_true');

$disclaimer = '시연용 예시 콘텐츠입니다. 실제 임상·제품 자료가 아니며 효능을 보증하지 않습니다.';
$compliance = "\n\n[시연용 안내] 실제 운영 자료는 의료기기 광고 사전심의 완료본만 배포하며, 텍스트·이미지를 임의 수정해 게시하면 의료법 위반 위험이 있습니다. 제공된 원본 규격대로 사용해 주세요.";

function dv_demo_term(string $taxonomy, string $name, string $slug): int
{
    $existing = term_exists($slug, $taxonomy);
    if ($existing) {
        $termId = (int) $existing['term_id'];
        wp_update_term($termId, $taxonomy, ['name' => $name]);
        return $termId;
    }
    $created = wp_insert_term($name, $taxonomy, ['slug' => $slug]);
    if (is_wp_error($created)) {
        throw new RuntimeException('Cannot create demo taxonomy: ' . $taxonomy);
    }
    return (int) $created['term_id'];
}

function dv_demo_post(string $type, string $slug, string $title, string $content, array $meta = [], array $terms = [], ?string $postedRelative = null): int
{
    static $richMap = null;
    if ($richMap === null) {
        $richFile = __DIR__ . '/rich-post-contents.php';
        if (! file_exists($richFile)) {
            $richFile = '/var/www/html/wp-content/themes/derma-vault/data/rich-post-contents.php';
        }
        $richMap = file_exists($richFile) ? require $richFile : [];
    }
    if (isset($richMap[$slug])) {
        $content = $richMap[$slug];
    }
    $existing = get_page_by_path($slug, OBJECT, $type);
    $payload = [
        'post_type' => $type,
        'post_status' => 'publish',
        'post_name' => $slug,
        'post_title' => $title,
        'post_content' => $content,
    ];
    if ($postedRelative !== null && $postedRelative !== '') {
        $stamp = strtotime($postedRelative);
        if ($stamp === false) {
            throw new RuntimeException('Invalid demo post date offset: ' . $postedRelative);
        }
        $local = wp_date('Y-m-d H:i:s', $stamp);
        $payload['post_date'] = $local;
        $payload['post_date_gmt'] = get_gmt_from_date($local);
        $payload['edit_date'] = true;
    }
    if ($existing) {
        $payload['ID'] = $existing->ID;
        $id = wp_update_post($payload, true);
    } else {
        $id = wp_insert_post($payload, true);
    }
    if (is_wp_error($id) || ! $id) {
        throw new RuntimeException('Cannot seed demo post: ' . $slug);
    }
    foreach ($meta as $key => $value) {
        update_post_meta((int) $id, $key, $value);
    }
    foreach ($terms as $taxonomy => $termIds) {
        wp_set_object_terms((int) $id, $termIds, $taxonomy);
    }
    if (function_exists('relevanssi_index_doc')) {
        relevanssi_index_doc((int) $id, true);
    }
    return (int) $id;
}

function dv_demo_pdf_bytes(): string
{
    $w = 1190;
    $h = 1684;
    $im = imagecreatetruecolor($w, $h);
    if ($im === false) {
        throw new RuntimeException('Cannot create demo PDF image.');
    }
    $bg = imagecolorallocate($im, 255, 255, 255);
    imagefilledrectangle($im, 0, 0, $w, $h, $bg);
    $border = imagecolorallocate($im, 220, 224, 220);
    imagerectangle($im, 40, 40, $w - 40, $h - 40, $border);

    $textColor = imagecolorallocate($im, 36, 43, 41);
    $font = '/var/www/html/wp-content/themes/derma-vault/assets/fonts/DroidSansFallback.ttf';
    $text = '샘플파일입니다.';
    $fontSize = 44;

    if (file_exists($font) && function_exists('imagettfbbox')) {
        $bbox = imagettfbbox($fontSize, 0, $font, $text);
        $textWidth = abs($bbox[2] - $bbox[0]);
        $textHeight = abs($bbox[7] - $bbox[1]);
        $x = (int) (($w - $textWidth) / 2);
        $y = (int) (($h / 2) + ($textHeight / 2));
        imagettftext($im, $fontSize, 0, $x, $y, $textColor, $font, $text);

        $subColor = imagecolorallocate($im, 120, 128, 122);
        $subText = 'Derma Vault 자료 라이브러리 시연용 가상 문서';
        $subBbox = imagettfbbox(16, 0, $font, $subText);
        $subWidth = abs($subBbox[2] - $subBbox[0]);
        imagettftext($im, 16, 0, (int) (($w - $subWidth) / 2), $y + 60, $subColor, $font, $subText);
    } else {
        imagestring($im, 5, (int) ($w / 2 - 100), (int) ($h / 2), 'SAMPLE FILE', $textColor);
    }

    ob_start();
    imagejpeg($im, null, 92);
    $jpg = ob_get_clean();
    imagedestroy($im);

    $jpgLen = strlen($jpg);
    $stream = "q\n595 0 0 842 0 0 cm\n/Im1 Do\nQ\n";
    $streamLen = strlen($stream);

    $pdf = "%PDF-1.4\n";
    $offsets = [];
    $offsets[1] = strlen($pdf);
    $pdf .= "1 0 obj\n<< /Type /Catalog /Pages 2 0 R >>\nendobj\n";
    $offsets[2] = strlen($pdf);
    $pdf .= "2 0 obj\n<< /Type /Pages /Kids [3 0 R] /Count 1 >>\nendobj\n";
    $offsets[3] = strlen($pdf);
    $pdf .= "3 0 obj\n<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /XObject << /Im1 4 0 R >> /ProcSet [/PDF /ImageC] >> /Contents 5 0 R >>\nendobj\n";
    $offsets[4] = strlen($pdf);
    $pdf .= "4 0 obj\n<< /Type /XObject /Subtype /Image /Width $w /Height $h /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length $jpgLen >>\nstream\n" . $jpg . "\nendstream\nendobj\n";
    $offsets[5] = strlen($pdf);
    $pdf .= "5 0 obj\n<< /Length $streamLen >>\nstream\n" . $stream . "endstream\nendobj\n";

    $xrefOffset = strlen($pdf);
    $pdf .= "xref\n0 6\n0000000000 65535 f \n";
    for ($i = 1; $i <= 5; $i++) {
        $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
    }
    $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n" . $xrefOffset . "\n%%EOF\n";

    return $pdf;
}

function dv_demo_png_bytes(): string
{
    if (! function_exists('imagecreatetruecolor')) {
        throw new RuntimeException('GD required for demo PNG.');
    }
    $w = 1200;
    $h = 800;
    $image = imagecreatetruecolor($w, $h);
    if ($image === false) {
        throw new RuntimeException('Cannot create demo PNG.');
    }
    $bg = imagecolorallocate($image, 255, 255, 255);
    imagefilledrectangle($image, 0, 0, $w, $h, $bg);
    $border = imagecolorallocate($image, 220, 224, 220);
    imagerectangle($image, 30, 30, $w - 30, $h - 30, $border);

    $textColor = imagecolorallocate($image, 36, 43, 41);
    $font = '/var/www/html/wp-content/themes/derma-vault/assets/fonts/DroidSansFallback.ttf';
    $text = '샘플파일입니다.';
    $fontSize = 40;

    if (file_exists($font) && function_exists('imagettfbbox')) {
        $bbox = imagettfbbox($fontSize, 0, $font, $text);
        $textWidth = abs($bbox[2] - $bbox[0]);
        $textHeight = abs($bbox[7] - $bbox[1]);
        $x = (int) (($w - $textWidth) / 2);
        $y = (int) (($h / 2) + ($textHeight / 2));
        imagettftext($image, $fontSize, 0, $x, $y, $textColor, $font, $text);

        $subColor = imagecolorallocate($image, 120, 128, 122);
        $subText = 'Derma Vault 자료 라이브러리 시연용 가상 이미지';
        $subBbox = imagettfbbox(16, 0, $font, $subText);
        $subWidth = abs($subBbox[2] - $subBbox[0]);
        imagettftext($image, 16, 0, (int) (($w - $subWidth) / 2), $y + 55, $subColor, $font, $subText);
    } else {
        imagestring($image, 5, (int) ($w / 2 - 100), (int) ($h / 2), 'SAMPLE FILE', $textColor);
    }

    ob_start();
    imagepng($image);
    imagedestroy($image);
    $bytes = ob_get_clean();
    if ($bytes === false || $bytes === '') {
        throw new RuntimeException('Cannot encode demo PNG.');
    }
    return $bytes;
}

function dv_demo_attach_material(int $postId, string $bytes, string $mime, bool $downloadAllowed, string $filename = ''): void
{
    $ext = in_array($mime, ['image/png', 'image/jpeg', 'image/webp'], true) ? 'png' : 'pdf';
    if ($filename === '') {
        $post = get_post($postId);
        $slug = $post ? $post->post_name : 'document';
        $filename = $slug . '.' . $ext;
    }

    $previous = (string) get_post_meta($postId, 'derma_object_key', true);
    $reuseExisting = $previous !== ''
        && \DermaVault\Storage\S3ObjectStorage::isMaterialKey($previous)
        && (string) get_post_meta($postId, 'derma_mime_type', true) === $mime;

    if (! $reuseExisting) {
        $storage = \DermaVault\Storage\S3ObjectStorage::fromEnvironment();
        if ($previous !== '' && \DermaVault\Storage\S3ObjectStorage::isMaterialKey($previous)) {
            try {
                $storage->delete($previous);
            } catch (Throwable) {
                // Keep seeding even if stale object already gone.
            }
        }
        $key = \DermaVault\Storage\S3ObjectStorage::materialKey();
        $storage->putPrivate($key, \GuzzleHttp\Psr7\Utils::streamFor($bytes), $mime);
        update_post_meta($postId, 'derma_object_key', $key);
    }

    update_post_meta($postId, 'derma_mime_type', $mime);
    update_post_meta($postId, 'derma_allow_view', '1');
    update_post_meta($postId, 'derma_download_allowed', $downloadAllowed ? '1' : '0');
    update_post_meta($postId, 'derma_file_name', $filename);
    $bytesLen = strlen($bytes);
    $sizeStr = $bytesLen < 1024 * 1024 ? number_format($bytesLen / 1024, 1) . ' KB' : number_format($bytesLen / (1024 * 1024), 1) . ' MB';
    update_post_meta($postId, 'derma_file_size', $sizeStr);
}

// —— Taxonomies (industry-style demo labels) ——
$catLifting = dv_demo_term('dv_video_category', '예시 리프팅', 'demo-lifting');
$catInject = dv_demo_term('dv_video_category', '예시 인젝션', 'demo-injection');
$catCombo = dv_demo_term('dv_video_category', '예시 복합 시술', 'demo-combo');
$catDevice = dv_demo_term('dv_video_category', '예시 장비 운용', 'demo-device');

$prodA = dv_demo_term('dv_material_product', '예시 리프트프로', 'demo-product-a');
$prodB = dv_demo_term('dv_material_product', '예시 피코라인', 'demo-product-b');
$prodC = dv_demo_term('dv_material_product', '예시 하이푸원', 'demo-product-c');

$typePop = dv_demo_term('dv_material_type', '원내 비치용 POP', 'demo-pop');
$typeDid = dv_demo_term('dv_material_type', '대기실 영상(DID)', 'demo-did');
$typeSns = dv_demo_term('dv_material_type', '디지털/SNS 홍보킷', 'demo-sns');
$typeClinical = dv_demo_term('dv_material_type', '학술·임상 자료', 'demo-clinical');

// —— Videos (webinar / on-demand archive tone) ——
dv_demo_post(
    'dv_video',
    'demo-video-lifting',
    '[예시] 고주파 리프팅 기초 웨비나 VOD',
    $disclaimer . "\n\n사전 등록 → 라이브 → 온디맨드 다시보기 흐름을 보여주는 시연용 VOD입니다.\n연자: 예시 연자 김민서 / 예시 더마클리닉\n안건: 환자 상담 포인트, 시술 전 점검, Q&A 하이라이트.",
    [
        'derma_presenter' => '예시 연자 김민서 · 예시 더마클리닉',
        'derma_duration' => '30:35',
        'derma_vimeo_id' => '1221039814',
    ],
    ['dv_video_category' => [$catLifting]],
    '-8 hours'
);

dv_demo_post(
    'dv_video',
    'demo-video-injection',
    '[예시] 인젝션 안전 수칙 개요',
    $disclaimer . "\n\n시술 전후 점검 체크리스트를 정리한 시연용 강의입니다. 실제 임상 프로토콜이 아닙니다.",
    [
        'derma_presenter' => '예시 연자 이준호 · 예시 스킨랩',
        'derma_duration' => '05:21',
        'derma_vimeo_id' => '1221014951',
    ],
    ['dv_video_category' => [$catInject]],
    '-3 days'
);

dv_demo_post(
    'dv_video',
    'demo-video-case-review',
    '[예시] 가상 증례 리뷰 하이라이트',
    $disclaimer . "\n\n교육용으로만 구성된 가상 증례 요약입니다. 환자 정보·효능 주장이 포함되지 않습니다.",
    [
        'derma_presenter' => '예시 연자 박서연 · 예시 아카데미',
        'derma_duration' => '01:13',
        'derma_vimeo_id' => '1135157368',
    ],
    ['dv_video_category' => [$catLifting]],
    '-2 weeks'
);

dv_demo_post(
    'dv_video',
    'demo-video-combo-protocol',
    '[예시] 복합 시술 상담 프레임 워크',
    $disclaimer . "\n\n웨비나 다시보기용 시연 콘텐츠입니다. 상담 대화 흐름만 다루하며 파라미터·효능을 제시하지 않습니다.",
    [
        'derma_presenter' => '예시 연자 최하늘 · 예시 메디센터',
        'derma_duration' => '42:00',
        'derma_vimeo_id' => '1221039814',
    ],
    ['dv_video_category' => [$catCombo]],
    '-2 months'
);

dv_demo_post(
    'dv_video',
    'demo-video-device',
    '[예시] 장비 유지보수·안전 점검 데모',
    $disclaimer . "\n\n정기 점검 및 핸드피스 관리 흐름을 설명하는 시연 영상입니다.",
    [
        'derma_presenter' => '예시 학술팀 이건우 파트장',
        'derma_duration' => '05:21',
        'derma_vimeo_id' => '1221014951',
    ],
    ['dv_video_category' => [$catDevice]],
    '-8 months'
);

// —— Materials (4 industry-style types × products) ——
$materials = [
    [
        'slug' => 'demo-material-pop-a',
        'title' => '[예시] 리프트프로 원내 브로슈어(POP)',
        'body' => "원내 비치용 브로슈어·리플렛 시연본입니다. 인쇄용 고해상도 PDF 형태를 가정합니다.\n심의필 번호(시연): DV-DEMO-2026-001",
        'product' => $prodA,
        'type' => $typePop,
        'mime' => 'application/pdf',
        'download' => true,
        'bytes' => 'pdf',
        'filename' => 'liftpro-clinic-brochure-2026.pdf',
        'ago' => '-3 hours',
    ],
    [
        'slug' => 'demo-material-pop-poster',
        'title' => '[예시] 피코라인 A3 포스터 원본',
        'body' => "대기실·상담실 게시용 A3 포스터 시연본입니다. 원본 규격 그대로 출력하도록 안내합니다.",
        'product' => $prodB,
        'type' => $typePop,
        'mime' => 'application/pdf',
        'download' => true,
        'bytes' => 'pdf',
        'filename' => 'picoline-waiting-room-poster-a3.pdf',
        'ago' => '-1 day',
    ],
    [
        'slug' => 'demo-material-did-loop',
        'title' => '[예시] 대기실 DID 루핑 안내서',
        'body' => "원내 모니터(DID) 재생용 루핑 영상 배포 안내 시연본입니다. 실제 영상 파일 대신 안내 PDF로 연결합니다.",
        'product' => $prodA,
        'type' => $typeDid,
        'mime' => 'application/pdf',
        'download' => true,
        'bytes' => 'pdf',
        'filename' => 'liftpro-did-looping-guide.pdf',
        'ago' => '-4 days',
    ],
    [
        'slug' => 'demo-material-sns-kit',
        'title' => '[예시] SNS·블로그 배너 홍보킷',
        'body' => "원내 블로그·인스타그램·카카오 채널용 배너 소스 시연본입니다. 임의 카피 변경 없이 제공 문구를 사용하세요.",
        'product' => $prodC,
        'type' => $typeSns,
        'mime' => 'image/png',
        'download' => true,
        'bytes' => 'png',
        'filename' => 'hifuone-digital-sns-banner-pack.png',
        'ago' => '-2 weeks',
    ],
    [
        'slug' => 'demo-material-clinical-slide',
        'title' => '[예시] 웨비나 발표 슬라이드 요약',
        'body' => "연자 승인 가정하의 발표 슬라이드 요약본(시연)입니다. 화면 캡처·외부 무단 배포를 금지하는 안내를 포함합니다.",
        'product' => $prodA,
        'type' => $typeClinical,
        'mime' => 'application/pdf',
        'download' => true,
        'bytes' => 'pdf',
        'filename' => 'webinar-clinical-summary-slides.pdf',
        'ago' => '-3 weeks',
    ],
    [
        'slug' => 'demo-material-protocol-guide',
        'title' => '[예시] 장비 사용자 점검 가이드',
        'body' => "의료진용 점검 체크리스트 시연본입니다. 실제 에너지 파라미터·시술 가이드를 대체하지 않습니다.",
        'product' => $prodB,
        'type' => $typeClinical,
        'mime' => 'application/pdf',
        'download' => true,
        'bytes' => 'pdf',
        'filename' => 'picoline-device-checklist-v2.pdf',
        'ago' => '-2 months',
    ],
    [
        'slug' => 'demo-material-product-a',
        'title' => '[예시] 리프트프로 제품 안내 브로슈어',
        'body' => "제품 구성·보관 안내를 담은 시연용 자료입니다.",
        'product' => $prodA,
        'type' => $typePop,
        'mime' => 'application/pdf',
        'download' => true,
        'bytes' => 'pdf',
        'filename' => 'liftpro-product-information-sheet.pdf',
        'ago' => '-5 months',
    ],
    [
        'slug' => 'demo-material-product-b',
        'title' => '[예시] 피코라인 시술 준비 체크리스트',
        'body' => "준비 체크리스트 형식의 시연용 이미지 자료입니다.",
        'product' => $prodB,
        'type' => $typeClinical,
        'mime' => 'image/png',
        'download' => true,
        'bytes' => 'png',
        'filename' => 'picoline-procedure-checklist.png',
        'ago' => '-14 months',
    ],
];

foreach ($materials as $item) {
    $id = dv_demo_post(
        'dv_material',
        $item['slug'],
        $item['title'],
        $disclaimer . "\n\n" . $item['body'] . $compliance,
        [],
        ['dv_material_product' => [$item['product']], 'dv_material_type' => [$item['type']]],
        $item['ago']
    );
    $bytes = $item['bytes'] === 'png' ? dv_demo_png_bytes() : dv_demo_pdf_bytes();
    dv_demo_attach_material($id, $bytes, $item['mime'], $item['download'], $item['filename']);
}

// —— Seminars (RSVP → live → archive) ——
$soon = gmdate('Y-m-d H:i:s', strtotime('+13 days'));
$soonEnd = gmdate('Y-m-d H:i:s', strtotime('+13 days +2 hours'));
$soon2 = gmdate('Y-m-d H:i:s', strtotime('+27 days'));
$soon2End = gmdate('Y-m-d H:i:s', strtotime('+27 days +90 minutes'));
$soonMid = gmdate('Y-m-d 14:00:00', strtotime('+6 days'));
$soonMidEnd = gmdate('Y-m-d 16:00:00', strtotime('+6 days'));
$soonOct = gmdate('Y-m-d 15:00:00', strtotime('+44 days'));
$soonOctEnd = gmdate('Y-m-d 18:00:00', strtotime('+44 days'));
$past = gmdate('Y-m-d H:i:s', strtotime('-30 days'));
$pastEnd = gmdate('Y-m-d H:i:s', strtotime('-30 days +2 hours'));

$seminarUpcoming = dv_demo_post(
    'dv_seminar',
    'demo-seminar-upcoming',
    '[예시] 가을 라이브 세미나 · 사전등록(RSVP)',
    $disclaimer . "\n\n주제: 고주파 리프팅 상담 프레임 (시연)\n좌장/연자: 예시 연자 김민서 · 예시 더마클리닉\n진행: 실시간 Q&A 포함\n\n사전 등록 후 행사 전일·당일 접속 안내가 발송되는 흐름을 가정한 시연용 일정입니다.",
    [
        'derma_seminar_starts_at' => $soon,
        'derma_seminar_ends_at' => $soonEnd,
        'derma_seminar_location' => '온라인 라이브 (시연) · 예시 Zoom',
        'derma_seminar_registration_url' => 'https://example.invalid/demo-seminar-rsvp',
    ]
);

dv_demo_post(
    'dv_seminar',
    'demo-seminar-skinbooster',
    '[예시] 스킨부스터 병합요법 라이브 세미나',
    $disclaimer . "\n\n주제: 리프팅 장비와 스킨부스터 병합 임상 노하우\n연자: 예시 연자 박진우 · 예시 메디컬센터\n진행: 온라인 실시간 스트리밍 및 라이브 Q&A",
    [
        'derma_seminar_starts_at' => $soonMid,
        'derma_seminar_ends_at' => $soonMidEnd,
        'derma_seminar_location' => '온라인 라이브 (시연) · 예시 Zoom',
        'derma_seminar_registration_url' => 'https://example.invalid/demo-skinbooster-rsvp',
    ]
);

dv_demo_post(
    'dv_seminar',
    'demo-seminar-combo',
    '[예시] 복합 시술 심포지엄 사전안내',
    $disclaimer . "\n\n오프라인+라이브 하이브리드 시연 일정입니다. 등록 시 병원명·연락처 재확인을 가정합니다.",
    [
        'derma_seminar_starts_at' => $soon2,
        'derma_seminar_ends_at' => $soon2End,
        'derma_seminar_location' => '예시 서울 컨퍼런스홀',
        'derma_seminar_registration_url' => 'https://example.invalid/demo-symposium',
    ]
);

dv_demo_post(
    'dv_seminar',
    'demo-seminar-symposium-autumn',
    '[예시] 하반기 항노화 리프팅 임상 심포지엄',
    $disclaimer . "\n\n하반기 정기 학술 심포지엄 시연 일정입니다. 최신 임상 트렌드와 장비 핸드피스 세팅 노하우를 공유합니다.",
    [
        'derma_seminar_starts_at' => $soonOct,
        'derma_seminar_ends_at' => $soonOctEnd,
        'derma_seminar_location' => '예시 서울 파르나스 컨벤션홀',
        'derma_seminar_registration_url' => 'https://example.invalid/demo-autumn-symposium',
    ]
);

dv_demo_post(
    'dv_seminar',
    'demo-seminar-past',
    '[예시] 여름 아카이브 세미나 · VOD 전환',
    $disclaimer . "\n\n지난 라이브가 온디맨드 VOD로 전환된 시연용 기록입니다. 실제 영상은 영상 아카이브에서 확인하는 흐름을 가정합니다.",
    [
        'derma_seminar_starts_at' => $past,
        'derma_seminar_ends_at' => $pastEnd,
        'derma_seminar_location' => '예시 부산 교육센터',
        'derma_seminar_registration_url' => '',
    ]
);

// —— Notices (compliance / membership / security) ——
dv_demo_post(
    'dv_notice',
    'demo-notice-important',
    '[예시] 자료실 이용·보안 안내',
    $disclaimer . "\n\nDerma Vault는 거래처 의료진 전용 폐쇄 아카이브입니다.\n\n· 승인 회원만 영상·자료·세미나·공지를 열람할 수 있습니다.\n· 자료 열람 시 이름·병원명·시각 워터마크가 표시되며 접근이 기록됩니다.\n· 화면 캡처, 녹화, 외부 무단 배포는 금지되며 지적재산권·계약 책임이 따름을 고지합니다.\n· 마케팅 자료는 심의 완료본 원본 규격으로만 사용하고 임의 수정 배포를 하지 마세요.",
    ['derma_is_important' => '1'],
    [],
    '-5 hours'
);

dv_demo_post(
    'dv_notice',
    'demo-notice-membership',
    '[예시] 회원 승인 소요 안내 (1~2영업일)',
    $disclaimer . "\n\n가입 시 의사 면허 또는 병원 사업자등록증 사본을 제출해 주세요. 운영팀이 요양기관·병원 정보 일치 여부를 검토하며, 승인까지 통상 1~2영업일이 소요될 수 있습니다. 승인 전에는 보호 자료 열람이 제한됩니다.",
    ['derma_is_important' => '1'],
    [],
    '-2 days'
);

dv_demo_post(
    'dv_notice',
    'demo-notice-ad-review',
    '[예시] 심의본 원본 사용 및 임의변경 금지',
    $disclaimer . "\n\n자료실에 등록된 브로슈어·포스터·영상은 의료기기 광고 사전심의 완료본을 가정한 시연 안내입니다. 병원이 텍스트나 이미지를 임의 수정해 배포하면 허위·과장 광고 위험이 있으므로, 제공된 원본 규격대로 출력·게시해 주세요.",
    ['derma_is_important' => '1'],
    [],
    '-10 days'
);

dv_demo_post(
    'dv_notice',
    'demo-notice-maintenance',
    '[예시] 정기 점검 예정 공지',
    $disclaimer . "\n\n시연 환경의 가상 점검 안내입니다. 실제 서비스 중단 일정은 운영 공지를 따릅니다.",
    ['derma_is_important' => '0'],
    [],
    '-6 weeks'
);

dv_demo_post(
    'dv_notice',
    'demo-notice-webinar-pipeline',
    '[예시] 웨비나 참여 안내 (등록→라이브→VOD)',
    $disclaimer . "\n\n세미나는 사전등록(RSVP) → 실시간 참여 → 온디맨드 다시보기 순으로 진행됩니다. 라이브 종료 후 연자 승인 슬라이드가 자료 라이브러리에 연계될 수 있습니다.",
    ['derma_is_important' => '0'],
    [],
    '-4 months'
);

// —— Approved demo member ——
$memberLogin = 'dv-demo-member';
$member = get_user_by('login', $memberLogin);
$password = bin2hex(random_bytes(24));
$memberData = [
    'user_login' => $memberLogin,
    'user_pass' => $password,
    'user_email' => 'demo-member@example.invalid',
    'display_name' => '예시 회원',
    'role' => 'subscriber',
];
if ($member) {
    $memberData['ID'] = $member->ID;
    $memberId = wp_update_user($memberData);
} else {
    $memberId = wp_insert_user($memberData);
}
if (is_wp_error($memberId)) {
    throw new RuntimeException('Cannot create demo member.');
}
update_user_meta((int) $memberId, 'derma_membership_status', 'approved');
update_user_meta((int) $memberId, 'derma_hospital', '예시 더마의원');
update_user_meta((int) $memberId, 'derma_phone', '01000000000');
update_user_meta((int) $memberId, 'derma_privacy_consent', '1');
update_user_meta((int) $memberId, 'derma_registered_seminar_ids', [(int) $seminarUpcoming]);

$credPath = '/tmp/derma-demo-member.json';
file_put_contents($credPath, json_encode([
    'url' => 'https://derma-demo.devfor.link/login/',
    'username' => $memberLogin,
    'email' => 'demo-member@example.invalid',
    'password' => $password,
], JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
chmod($credPath, 0600);

flush_rewrite_rules(true);
echo "Demo synthetic content and approved member ready; credentials saved privately, not printed.\n";
