<?php
/*
The controller file handles user input and interaction. It processes requests,
invokes business logic, and updates the model as needed.

This example uses the table created by src/tables/users.sql

@author Victor Béser
*/
require __DIR__ . '/../models/LoadModel.php';
require __DIR__ . '/../models/SecureRequestModel.php';

class UsersController
{

    // Login function
    public function main()
    {
        // CPF here is the ID for the user in this example
        $cpf = isset($_POST['cpf']) && is_string($_POST['cpf']) ? preg_replace('/\D/', '', $_POST['cpf']) : '';
        $password = isset($_POST['password']) && is_string($_POST['password']) ? $_POST['password'] : '';

        // Searching for an especific cpf in database using DatabaseModel with params
        $database = DatabaseModel::connection(EnvModel::env("DB"));
        $user = $database->execute("SELECT id, first_name, last_name, email, cpf, phone_number, role, password FROM users WHERE cpf = :cpf", array(
            ":cpf" => $cpf
        ))->fetch(PDO::FETCH_ASSOC);

        // The password is checked in PHP, never in the SQL query
        if ($cpf === '' || !$user || !TreatModel::verifyPassword($password, $user["password"])) {
            // LogModel::log("Login fail");
            ResponseModel::json(false, "User or pass not found!");
            return;
        }

        // Old md5 passwords are upgraded automatically in the first login
        if (TreatModel::needsRehash($user["password"])) {
            $database->execute("UPDATE users SET password = :pass WHERE id = :id", array(
                ":pass" => TreatModel::hash($password),
                ":id" => $user["id"]
            ));
        }

        // Set authentication, user infos and authorization
        AuthModel::login(array(
            "id" => $user["id"],
            "name" => trim($user["first_name"] . " " . $user["last_name"]),
            "email" => $user["email"],
            "cpf" => $user["cpf"],
            "phone" => $user["phone_number"],
        ), $user["role"]);

        // LogModel::log("Login success");
        ResponseModel::json(true, array("authority" => strtolower((string) $user["role"]), "id" => $user["id"]));

    }


    public function getUsers()
    {

        // Every action that returns or changes data must check who is asking
        if (!AuthModel::verify(null, "admin")) {
            ResponseModel::json(false, "Unauthorized", 401);
            return;
        }

        // Select only the necessary columns, never return the password
        $result = DatabaseModel::connection(EnvModel::env("DB"))->execute("SELECT id, username, first_name, last_name, email, role FROM users");

        ResponseModel::json(true, $result->fetchAll(PDO::FETCH_ASSOC));

    }

}

SecureRequestModel::run(new UsersController());
