<?php

class Booking
{
    private $conn;

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Sana formatini tekshirish
    private function validDate($date)
    {
        if (!is_string($date) || $date === '') {
            return false;
        }

        $dateObject = DateTime::createFromFormat(
            '!Y-m-d',
            $date,
            new DateTimeZone('Asia/Tashkent')
        );

        return $dateObject &&
            $dateObject->format('Y-m-d') === $date;
    }

    // Yangi buyurtma yaratish
    public function create($data)
    {
        $name = trim($data['full_name'] ?? '');
        $phone = trim($data['phone'] ?? '');

        $carId = filter_var(
            $data['automobile_id'] ?? '',
            FILTER_VALIDATE_INT
        );

        $startDate = $data['start_date'] ?? '';
        $endDate = $data['end_date'] ?? '';

        // Ism uzunligini UTF-8 belgilarida tekshirish
        preg_match_all('/./us', $name, $nameCharacters);
        $nameLength = count($nameCharacters[0]);

        // Asosiy ma'lumotlarni tekshirish
        if (
            $name === '' ||
            $nameLength > 150 ||
            !$carId ||
            $carId < 1 ||
            !$this->validDate($startDate) ||
            !$this->validDate($endDate)
        ) {
            return [
                'success' => false,
                'message' => "Ma'lumotlar noto'g'ri!"
            ];
        }

        // Telefon raqamini tekshirish
        $cleanPhone = preg_replace('/[\s()+-]/', '', $phone);

        if (!preg_match('/^\d{9,15}$/', $cleanPhone)) {
            return [
                'success' => false,
                'message' => "Telefon raqami noto'g'ri!"
            ];
        }

        // Toshkent vaqti bo'yicha bugungi sana
        $timezone = new DateTimeZone('Asia/Tashkent');

        $today = new DateTime('today', $timezone);
        $start = new DateTime($startDate, $timezone);
        $end = new DateTime($endDate, $timezone);

        // O'tgan sanalarni taqiqlash
        if ($start < $today) {
            return [
                'success' => false,
                'message' => "O'tgan sanaga buyurtma berib bo'lmaydi!"
            ];
        }

        // Sanalarni tekshirish
        if ($end < $start) {
            return [
                'success' => false,
                'message' => "Tugash sanasi boshlanish sanasidan oldin bo'lishi mumkin emas!"
            ];
        }

        // Ijara kunlarini hisoblash
        $days = (int)$start->diff($end)->days + 1;

        try {
            $this->conn->beginTransaction();

            /*
             * Avtomobil qatorini bloklash.
             * Bu bir vaqtda kelgan buyurtmalarni
             * ketma-ket tekshirishga yordam beradi.
             */
            $stmt = $this->conn->prepare(
                "SELECT id, daily_price, status
                 FROM automobiles
                 WHERE id = :id
                 FOR UPDATE"
            );

            $stmt->execute([
                ':id' => $carId
            ]);

            $car = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$car || $car['status'] !== 'available') {
                $this->conn->rollBack();

                return [
                    'success' => false,
                    'message' => "Avtomobil mavjud emas!"
                ];
            }

            // Tanlangan sanalarda avtomobil bandligini tekshirish
            $stmt = $this->conn->prepare(
                "SELECT id
                 FROM bookings
                 WHERE automobile_id = :car_id
                 AND status IN ('pending', 'confirmed')
                 AND start_date <= :end_date
                 AND end_date >= :start_date
                 LIMIT 1"
            );

            $stmt->execute([
                ':car_id' => $carId,
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ]);

            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $this->conn->rollBack();

                return [
                    'success' => false,
                    'message' => "Bu avtomobil tanlangan sanalarda band!"
                ];
            }

            // Narxni faqat bazadan olish
            $dailyPrice = (float)$car['daily_price'];
            $totalPrice = $dailyPrice * $days;

            // Mijozni saqlash
            $stmt = $this->conn->prepare(
                "INSERT INTO customers
                 (full_name, phone)
                 VALUES
                 (:name, :phone)"
            );

            $stmt->execute([
                ':name' => $name,
                ':phone' => $cleanPhone
            ]);

            $customerId = $this->conn->lastInsertId();

            // Buyurtmani saqlash
            $stmt = $this->conn->prepare(
                "INSERT INTO bookings
                (
                    customer_id,
                    automobile_id,
                    start_date,
                    end_date,
                    days,
                    daily_price,
                    total_price,
                    status
                )
                VALUES
                (
                    :customer_id,
                    :car_id,
                    :start_date,
                    :end_date,
                    :days,
                    :daily_price,
                    :total_price,
                    'pending'
                )"
            );

            $stmt->execute([
                ':customer_id' => $customerId,
                ':car_id' => $carId,
                ':start_date' => $startDate,
                ':end_date' => $endDate,
                ':days' => $days,
                ':daily_price' => $dailyPrice,
                ':total_price' => $totalPrice
            ]);

            $bookingId = $this->conn->lastInsertId();

            // Tranzaksiyani yakunlash
            $this->conn->commit();

            return [
                'success' => true,
                'message' => "Buyurtma muvaffaqiyatli yaratildi!",
                'booking_id' => $bookingId,
                'days' => $days,
                'total_price' => $totalPrice
            ];

        } catch (PDOException $e) {

            if ($this->conn->inTransaction()) {
                $this->conn->rollBack();
            }

            error_log($e->getMessage());

            return [
                'success' => false,
                'message' => "Buyurtmani saqlashda xatolik yuz berdi!"
            ];
        }
    }
}