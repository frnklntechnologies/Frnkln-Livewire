@echo off
title Frnkln - Gerador de Pacote para Instalacao Limpa
powershell.exe -NoLogo -NoProfile -ExecutionPolicy Bypass -File "%~dp0create-clean-zip.ps1"

