@echo off
setlocal

cd /d "%~dp0"

echo.
echo ========================================
echo  ArgoMi BestShop - project checks
echo ========================================
echo.

echo [0/4] Mazani cache aplikace a testu...
if exist "temp\cache" (
    rmdir /s /q "temp\cache"
    if exist "temp\cache" (
        echo Chyba: Nepodarilo se smazat slozku temp\cache. Zkontroluj, zda neni otevrena nebo pouzivana.
        goto :failed
    )
    echo OK: Slozka temp\cache byla uspesne smazana.
) else (
    echo OK: Slozka temp\cache neexistuje, neni co mazat.
)
if exist "temp\testing\cache" (
    rmdir /s /q "temp\testing\cache"
    if exist "temp\testing\cache" (
        echo Chyba: Nepodarilo se smazat slozku temp\testing\cache.
        goto :failed
    )
    echo OK: Testovaci cache byla smazana.
)

echo.
echo [1/4] Nette Tester
call composer run test
if errorlevel 1 goto :failed

echo.
echo [2/4] PHPStan
call composer run phpstan
if errorlevel 1 goto :failed

echo.
echo [3/4] PHP-CS-Fixer
call composer run cs
if errorlevel 1 goto :failed

echo.
echo [4/4] Deptrac
call composer run arch
if errorlevel 1 goto :failed

echo.
echo ========================================
echo  All active checks passed.
echo ========================================
exit /b 0

:failed
echo.
echo ========================================
echo  CHECK FAILED - see the output above.
echo  Remaining checks were skipped.
echo ========================================
exit /b 1
