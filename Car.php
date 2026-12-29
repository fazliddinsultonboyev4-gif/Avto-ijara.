
<?php

class Car
{
    private $conn;
    private $table = "automobiles";

    public function __construct($db)
    {
        $this->conn = $db;
    }

    // Barcha avtomobillar
    public function getAll()
    {
        $query = "SELECT * FROM automobiles ORDER BY id DESC";
        $stmt = $this->conn->prepare($query);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Bitta avtomobil
    public function getById($id)
    {
        $stmt = $this->conn->prepare(
            "SELECT * FROM automobiles WHERE id = :id"
        );

        $stmt->execute([':id' => $id]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    // Avtomobil qo'shish
    public function create($data)
    {
        $sql = "INSERT INTO automobiles
        (name, brand, daily_price, image, description)
        VALUES (:name, :brand, :price, :image, :description)";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':name' => $data['name'],
            ':brand' => $data['brand'],
            ':price' => $data['daily_price'],
            ':image' => $data['image'],
            ':description' => $data['description']
        ]);
    }

    // Avtomobil tahrirlash
    public function update($id, $data)
    {
        $sql = "UPDATE automobiles SET
        name = :name,
        brand = :brand,
        daily_price = :price,
        image = :image,
        description = :description
        WHERE id = :id";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            ':name' => $data['name'],
            ':brand' => $data['brand'],
            ':price' => $data['daily_price'],
            ':image' => $data['image'],
            ':description' => $data['description'],
            ':id' => $id
        ]);
    }

    // Avtomobil o'chirish
    public function delete($id)
    {
        $stmt = $this->conn->prepare(
            "DELETE FROM automobiles WHERE id = :id"
        );

        return $stmt->execute([':id' => $id]);
    }
}
