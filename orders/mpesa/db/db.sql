-- Create database and tables for M-Pesa STK demo
CREATE DATABASE IF NOT EXISTS mpesa_demo CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE mpesa_demo;

-- Tracks initial STK requests initiated by our site
CREATE TABLE IF NOT EXISTS mpesa_stk_requests (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    MerchantRequestID VARCHAR(64) NULL,
    CheckoutRequestID VARCHAR(64) NULL UNIQUE,
    CustomerMSISDN VARCHAR(20) NOT NULL,
    Amount INT NOT NULL,
    AccountReference VARCHAR(64) NULL,
    Status VARCHAR(16) NULL,
    ResultCode VARCHAR(8) NULL,
    ResultDesc VARCHAR(255) NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UpdatedAt DATETIME NULL
) ENGINE=InnoDB;

-- Stores callback payload details from Safaricom
CREATE TABLE IF NOT EXISTS mpesa_stk_callbacks (
    ID INT AUTO_INCREMENT PRIMARY KEY,
    CheckoutRequestID VARCHAR(64) NOT NULL,
    ResultCode VARCHAR(8) NULL,
    ResultDesc VARCHAR(255) NULL,
    Amount DECIMAL(10,2) NULL,
    MpesaReceiptNumber VARCHAR(32) NULL,
    PhoneNumber VARCHAR(20) NULL,
    TransactionDate VARCHAR(20) NULL,
    RawPayload JSON NULL,
    CreatedAt DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX (CheckoutRequestID)
) ENGINE=InnoDB;
