<?php
/*
The controller file handles user input and interaction. It processes requests,
invokes business logic, and updates the model as needed.

@author Victor Béser
*/
require __DIR__ . '/../models/LoadModel.php';
require __DIR__ . '/../models/SecureRequestModel.php';

class LogoutController {

    public function main() {
        // Your code here
        $userId = AuthModel::getContext('id');
        AuthModel::logout();
        LogModel::log("logout user id: " . $userId);
        ResponseModel::json(true, "Logout!");
    }

}

SecureRequestModel::run(new LogoutController());