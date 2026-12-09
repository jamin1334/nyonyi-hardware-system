@echo off
setlocal
if exist "C:\xampp\xampp-control.exe" (
  start "XAMPP Control Panel" "C:\xampp\xampp-control.exe"
) else (
  echo XAMPP was not found at C:\xampp.
  echo Install XAMPP or edit this launcher with your XAMPP folder path.
  pause
)
start "Hardware Shop" "http://localhost/hardware-shop/"
endlocal
