"""Verify authenticated users can sign out on a narrow screen."""

import os

from playwright.sync_api import sync_playwright


def main():
    url = os.environ["BOOKMANAGER_BROWSER_URL"]
    username = os.environ["BOOKMANAGER_BROWSER_USER"]
    password = os.environ["BOOKMANAGER_BROWSER_PASSWORD"]

    with sync_playwright() as playwright:
        browser = playwright.chromium.launch(headless=True, channel="chrome")
        try:
            page = browser.new_page(viewport={"width": 390, "height": 844})
            page.goto(url, wait_until="networkidle")
            page.get_by_label("Administrador").fill(username)
            page.get_by_label("Contraseña").fill(password)
            page.get_by_role("button", name="Iniciar sesión").click()
            page.wait_for_load_state("networkidle")
            assert page.get_by_role("heading", name="Inicio").is_visible()

            logout = page.get_by_role("button", name="Cerrar sesión")
            assert logout.is_visible(), "El botón de cerrar sesión debe estar visible en móvil"
            logout.click()
            page.wait_for_load_state("networkidle")
            assert page.get_by_role("button", name="Iniciar sesión").is_visible()
            page.goto(url, wait_until="networkidle")
            assert page.get_by_role("button", name="Iniciar sesión").is_visible()
            print("Mobile logout: OK")
        finally:
            browser.close()


if __name__ == "__main__":
    main()
