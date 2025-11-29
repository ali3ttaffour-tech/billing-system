@echo off
cd /d C:\projecte\Institute_Billing_Backend
C:\xampp\php\php.exe artisan schedule:run >> "C:\projecte\Institute_Billing_Backend\scheduler_log.txt" 2>&1
