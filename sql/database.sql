CREATE TABLE `address` (
    `address_id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) DEFAULT NULL,
    `street` varchar(255) DEFAULT NULL,
    `barangay` varchar(255) DEFAULT NULL,
    `district` varchar(255) DEFAULT NULL,
    `city` varchar(100) DEFAULT NULL,
    `province` varchar(100) DEFAULT NULL,
    PRIMARY KEY (`address_id`),
    KEY `idx_user_id` (`user_id`),
    CONSTRAINT `address_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`User_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `admin` (
    `admin_id` int(11) NOT NULL AUTO_INCREMENT,
    `username` varchar(50) NOT NULL,
    `password` varchar(255) NOT NULL,
    `role` varchar(50) DEFAULT 'admin',
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`admin_id`),
    UNIQUE KEY `username` (`username`),
    KEY `idx_admin_username` (`username`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `admin_menu` (
    `product_id` int(11) NOT NULL AUTO_INCREMENT,
    `product_name` varchar(255) NOT NULL,
    `price` decimal(10, 2) NOT NULL,
    PRIMARY KEY (`product_id`)
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `cart_item` (
    `id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `product_id` int(11) NOT NULL,
    `quantity` int(11) NOT NULL DEFAULT 1,
    PRIMARY KEY (`id`),
    KEY `idx_cart_user` (`user_id`),
    KEY `idx_cart_product` (`product_id`),
    CONSTRAINT `cart_item_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`User_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `cart_item_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `menu` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `CONSTRAINT_1` CHECK (`quantity` > 0)
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `category` (
    `category_id` int(11) NOT NULL AUTO_INCREMENT,
    `category_name` varchar(50) NOT NULL,
    PRIMARY KEY (`category_id`),
    UNIQUE KEY `idx_category_name` (`category_name`)
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `gcash` (
    `gcash_id` int(11) NOT NULL AUTO_INCREMENT,
    `payment_method_id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `gcash_number` varchar(20) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`gcash_id`),
    KEY `idx_gcash` (`gcash_number`),
    KEY `gcash_userid` (`user_id`),
    KEY `gcash_paymentmethodid` (`payment_method_id`),
    CONSTRAINT `gcash_paymentmethodid` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_method` (`payment_method_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `gcash_userid` FOREIGN KEY (`user_id`) REFERENCES `user` (`User_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `login_records` (
    `record_id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) DEFAULT NULL,
    `status` enum('successful', 'failed') NOT NULL,
    `login_timestamp` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`record_id`),
    KEY `idx_login_user` (`user_id`),
    CONSTRAINT `login_records_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`User_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;


CREATE TABLE `menu` (
    `product_id` int(11) NOT NULL AUTO_INCREMENT,
    `product_name` varchar(100) NOT NULL,
    `category_id` int(11) NOT NULL,
    `price` decimal(10, 2) NOT NULL,
    `image_url` varchar(255) NOT NULL,
    PRIMARY KEY (`product_id`),
    KEY `idx_category_id` (`category_id`),
    CONSTRAINT `menu_ibfk_1` FOREIGN KEY (`category_id`) REFERENCES `category` (`category_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `CONSTRAINT_1` CHECK (`price` >= 0)
) ENGINE = InnoDB AUTO_INCREMENT = 1  DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `orders` (
    `order_id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) NOT NULL,
    `payment_method_id` int(11) NOT NULL,
    `service_id` int(11) NOT NULL,
    `total_amount` decimal(10, 2) NOT NULL,
    `contact_number` varchar(50) DEFAULT NULL,
    `status_id` int(11) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`order_id`),
    KEY `idx_orders_user` (`user_id`),
    KEY `idx_orders_payment` (`payment_method_id`),
    KEY `idx_orders_service` (`service_id`),
    KEY `idx_orders_status` (`status_id`),
    CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`User_id`) ON DELETE CASCADE,
    CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_method` (`payment_method_id`),
    CONSTRAINT `orders_ibfk_4` FOREIGN KEY (`status_id`) REFERENCES `order_status` (`status_id`),
    CONSTRAINT `CONSTRAINT_1` CHECK (`total_amount` >= 0)
) ENGINE = InnoDB AUTO_INCREMENT = 11 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `order_header` (
    `order_id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) DEFAULT NULL,
    `order_date` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`order_id`),
    KEY `idx_order_user` (`user_id`),
    CONSTRAINT `order_header_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`User_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 10 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `order_item` (
    `order_item_id` int(11) NOT NULL AUTO_INCREMENT,
    `order_id` int(11) DEFAULT NULL,
    `product_id` int(11) DEFAULT NULL,
    `quantity` int(11) NOT NULL CHECK (`quantity` > 0),
    `price` decimal(10, 2) NOT NULL CHECK (`price` >= 0),
    PRIMARY KEY (`order_item_id`),
    KEY `idx_order_item_order` (`order_id`),
    KEY `idx_order_item_product` (`product_id`),
    CONSTRAINT `order_item_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `menu` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `order_item_ibfk_3` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE = InnoDB AUTO_INCREMENT = 15 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `order_status` (
    `status_id` int(11) NOT NULL AUTO_INCREMENT,
    `status_name` varchar(50) NOT NULL,
    PRIMARY KEY (`status_id`),
    UNIQUE KEY `idx_order_status_name` (`status_name`)
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `payment` (
    `payment_id` int(11) NOT NULL AUTO_INCREMENT,
    `user_id` int(11) DEFAULT NULL,
    `order_id` int(11) DEFAULT NULL,
    `payment_method_id` int(11) NOT NULL,
    `payment_date` timestamp NOT NULL DEFAULT current_timestamp(),
    `total` decimal(10, 2) DEFAULT NULL,
    PRIMARY KEY (`payment_id`),
    KEY `idx_payment_user` (`user_id`),
    KEY `idx_payment_order` (`order_id`),
    KEY `idx_payment_method` (`payment_method_id`),
    CONSTRAINT `payment_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user` (`User_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `payment_ibfk_3` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_method` (`payment_method_id`),
    CONSTRAINT `CONSTRAINT_1` CHECK (`total` >= 0)
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `payment_method` (
    `payment_method_id` int(11) NOT NULL AUTO_INCREMENT,
    `method_name` varchar(50) NOT NULL,
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`payment_method_id`),
    KEY `idx_method_name` (`method_name`)
) ENGINE = InnoDB AUTO_INCREMENT = 1 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

CREATE TABLE `credit_debit` (
    `credit_debit_id` int(11) NOT NULL AUTO_INCREMENT,
    `payment_method_id` int(11) NOT NULL,
    `user_id` int(11) NOT NULL,
    `card_number` varchar(16) NOT NULL,
    `expiration_date` date NOT NULL,
    `ccv` varchar(4) NOT NULL, -- Added CCV column
    `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`credit_debit_id`),
    KEY `credit_debit_userid` (`user_id`),
    KEY `credit_debit_paymentmethodid` (`payment_method_id`),
    CONSTRAINT `credit_debit_paymentmethodid` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_method` (`payment_method_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `credit_debit_userid` FOREIGN KEY (`user_id`) REFERENCES `user` (`User_id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `check_card_number_length` CHECK (
        octet_length(`card_number`) = 16
    )
) ENGINE = InnoDB DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;

	CREATE TABLE `user` (
    `User_id` int(11) NOT NULL AUTO_INCREMENT,
    `username` varchar(50) NOT NULL,
    `email` varchar(255) NOT NULL,
    `first_name` varchar(255) NOT NULL,
    `last_name` varchar(255) NOT NULL,
    `password` varchar(255) NOT NULL,
    PRIMARY KEY (`User_id`),
    UNIQUE KEY `email` (`email`),
    KEY `idx_username` (`username`),
    KEY `idx_email` (`email`)
) ENGINE = InnoDB AUTO_INCREMENT = 9 DEFAULT CHARSET = utf8mb4 COLLATE = utf8mb4_general_ci;