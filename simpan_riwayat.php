<?php
header("Content-Type: application/json; charset=UTF-8");
require_once "koneksi.php";

$method = $_SERVER['REQUEST_METHOD'];

try {
    // Simpan riwayat baru (POST)
    if ($method === 'POST') {
        $data = json_decode(file_get_contents("php://input"), true);
        if (!is_array($data)) {
            http_response_code(400);
            echo json_encode(["status" => "error", "pesan" => "Format JSON tidak valid."]);
            exit;
        }

        $jenis_turunan   = $data['jenis_turunan'] ?? '';
        $soal_input      = trim($data['soal_input'] ?? '');
        $hasil_akhir     = trim($data['hasil_akhir'] ?? '');
        $status_validasi = trim($data['status_validasi'] ?? 'Valid');

        if (!in_array($jenis_turunan, ['aljabar', 'trigonometri'], true) || $soal_input === '') {
            http_response_code(400);
            echo json_encode(["status" => "error", "pesan" => "Data tidak lengkap atau tidak valid."]);
            exit;
        }

        $stmt = $conn->prepare(
            "INSERT INTO riwayat_turunan (jenis_turunan, soal_input, hasil_akhir, status_validasi) VALUES (?, ?, ?, ?)"
        );
        $stmt->bind_param("ssss", $jenis_turunan, $soal_input, $hasil_akhir, $status_validasi);
        $stmt->execute();

        echo json_encode(["status" => "ok", "id" => $stmt->insert_id]);
        $stmt->close();
        exit;
    }

    // Ambil 20 riwayat terakhir (GET)
    if ($method === 'GET') {
        $result = $conn->query(
            "SELECT id, jenis_turunan, soal_input, hasil_akhir, status_validasi, waktu_hitung
             FROM riwayat_turunan
             ORDER BY id DESC
             LIMIT 20"
        );
        $rows = $result->fetch_all(MYSQLI_ASSOC);
        echo json_encode(["status" => "ok", "data" => $rows]);
        exit;
    }

    http_response_code(405);
    echo json_encode(["status" => "error", "pesan" => "Metode HTTP tidak didukung."]);
} catch (mysqli_sql_exception $e) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "pesan"  => "Query database gagal: " . $e->getMessage()
    ]);
}
?>