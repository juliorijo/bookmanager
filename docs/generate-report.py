from pathlib import Path

from reportlab.lib import colors
from reportlab.lib.enums import TA_CENTER
from reportlab.lib.pagesizes import letter
from reportlab.lib.styles import ParagraphStyle
from reportlab.lib.units import inch
from reportlab.pdfbase import pdfmetrics
from reportlab.pdfbase.ttfonts import TTFont
from reportlab.pdfgen import canvas
from reportlab.lib.utils import ImageReader
from reportlab.platypus import Image, Paragraph
from PIL import Image as PillowImage
import reportlab


ROOT = Path(__file__).resolve().parents[1]
OUTPUT = ROOT / "docs" / "BookManager-Architecture-Deployment.pdf"
SCREENSHOTS = ROOT / "docs" / "capturas-remotas"
PAGE_WIDTH, PAGE_HEIGHT = letter
MARGIN = 42

TEAL = colors.HexColor("#12645c")
DARK = colors.HexColor("#183b38")
MUTED = colors.HexColor("#637572")
PALE = colors.HexColor("#edf6f3")
LINE = colors.HexColor("#dce8e4")
FONT_DIR = Path(reportlab.__file__).resolve().parent / "fonts"
pdfmetrics.registerFont(TTFont("VeraBM", str(FONT_DIR / "Vera.ttf")))
pdfmetrics.registerFont(TTFont("VeraBMBold", str(FONT_DIR / "VeraBd.ttf")))
pdfmetrics.registerFontFamily(
    "VeraBM",
    normal="VeraBM",
    bold="VeraBMBold",
    italic="VeraBM",
    boldItalic="VeraBMBold",
)

BODY = ParagraphStyle(
    "Body",
    fontName="VeraBM",
    fontSize=9,
    leading=12,
    textColor=DARK,
    spaceAfter=0,
)
SMALL = ParagraphStyle(
    "Small",
    parent=BODY,
    fontName="VeraBM",
    fontSize=8,
    leading=10,
    textColor=MUTED,
)
CAPTION = ParagraphStyle(
    "Caption",
    parent=SMALL,
    fontName="VeraBM",
    alignment=TA_CENTER,
    textColor=DARK,
)


def paragraph(pdf, text, x, top, width, style=BODY):
    item = Paragraph(text, style)
    _, height = item.wrap(width, PAGE_HEIGHT)
    item.drawOn(pdf, x, top - height)
    return top - height


def page_chrome(pdf, number):
    pdf.setStrokeColor(LINE)
    pdf.line(MARGIN, 34, PAGE_WIDTH - MARGIN, 34)
    pdf.setFont("VeraBM", 8)
    pdf.setFillColor(MUTED)
    pdf.drawString(MARGIN, 22, "BookManager | Proyecto final PHP + MySQL")
    pdf.drawRightString(PAGE_WIDTH - MARGIN, 22, f"{number} / 3")


def section(pdf, title, x, top, width):
    pdf.setFont("VeraBMBold", 13)
    pdf.setFillColor(TEAL)
    pdf.drawString(x, top - 13, title)
    return top - 23


def draw_table_row(pdf, x, top, widths, cells, header=False):
    styles = [BODY] * len(cells)
    if header:
        styles = [
            ParagraphStyle(
                "Header",
                parent=BODY,
                fontName="VeraBMBold",
                fontSize=8.5,
                leading=11,
            )
        ] * len(cells)

    wrapped = []
    row_height = 10
    for cell, width, style in zip(cells, widths, styles):
        item = Paragraph(cell, style)
        _, height = item.wrap(width - 14, PAGE_HEIGHT)
        wrapped.append((item, height))
        row_height = max(row_height, height + 12)

    if header:
        pdf.setFillColor(PALE)
        pdf.rect(x, top - row_height, sum(widths), row_height, fill=1, stroke=0)
    pdf.setStrokeColor(LINE)
    pdf.rect(x, top - row_height, sum(widths), row_height, fill=0, stroke=1)
    current_x = x
    for width, (item, height) in zip(widths, wrapped):
        pdf.line(current_x, top, current_x, top - row_height)
        item.drawOn(pdf, current_x + 7, top - 6 - height)
        current_x += width
    pdf.line(current_x, top, current_x, top - row_height)
    return top - row_height


def draw_screenshot(pdf, filename, caption, x, top, width, height, crop=None):
    source = SCREENSHOTS / filename
    if crop is not None:
        with PillowImage.open(source) as original:
            image = original.crop(crop)
        image_width, image_height = image.size
        image_source = ImageReader(image)
    else:
        image = Image(str(source))
        image_width, image_height = image.imageWidth, image.imageHeight
        image_source = str(source)
    scale = min(width / image_width, height / image_height)
    drawn_width, drawn_height = image_width * scale, image_height * scale
    pdf.drawImage(
        image_source,
        x + (width - drawn_width) / 2,
        top - drawn_height,
        width=drawn_width,
        height=drawn_height,
        preserveAspectRatio=True,
        mask="auto",
    )
    pdf.setStrokeColor(LINE)
    pdf.rect(x, top - height, width, height, fill=0, stroke=1)
    paragraph(pdf, caption, x, top - height - 5, width, CAPTION)


def build():
    pdf = canvas.Canvas(str(OUTPUT), pagesize=letter)
    pdf.setTitle("BookManager: Arquitectura y despliegue en alwaysdata")
    pdf.setAuthor("Julio Rijo")

    # Page 1: architecture and scope.
    pdf.setFillColor(DARK)
    pdf.setFont("VeraBMBold", 25)
    pdf.drawString(MARGIN, 745, "BookManager")
    pdf.setFillColor(MUTED)
    pdf.setFont("VeraBM", 11)
    pdf.drawString(MARGIN, 725, "Julio Rijo | Proyecto final PHP + MySQL | 3 de diciembre de 2026")
    pdf.setFillColor(PALE)
    pdf.roundRect(MARGIN, 659, PAGE_WIDTH - 2 * MARGIN, 48, 7, fill=1, stroke=0)
    pdf.setFillColor(TEAL)
    pdf.rect(MARGIN, 659, 4, 48, fill=1, stroke=0)
    paragraph(
        pdf,
        '<b>Aplicación publicada:</b> <link href="https://juliorijo.alwaysdata.net/">'
        "https://juliorijo.alwaysdata.net/</link><br/>"
        "Hosting alwaysdata; PHP 8.3 y MariaDB 11.8 mediante PDO MySQL.",
        MARGIN + 14,
        694,
        PAGE_WIDTH - 2 * MARGIN - 28,
    )

    y = section(pdf, "Objetivo y alcance", MARGIN, 642, PAGE_WIDTH - 2 * MARGIN)
    y = paragraph(
        pdf,
        "BookManager administra títulos y tiendas de una librería. Es un proyecto "
        "independiente del repositorio de ejercicios del curso; conserva las tablas "
        "de negocio y añade únicamente la tabla administrativa propia.",
        MARGIN,
        y,
        PAGE_WIDTH - 2 * MARGIN,
    )
    y = section(pdf, "Arquitectura de la solicitud", MARGIN, y - 14, PAGE_WIDTH - 2 * MARGIN)

    flow_y, box_h = y - 4, 43
    gap = 8
    box_w = (PAGE_WIDTH - 2 * MARGIN - 3 * gap) / 4
    flow = [
        ("Navegador", "Interfaz Bootstrap 5"),
        ("public/index.php", "Rutas y sesión"),
        ("Controladores", "Validación y acciones"),
        ("Repositorios PDO", "MySQL preparado"),
    ]
    for index, (heading, detail) in enumerate(flow):
        x = MARGIN + index * (box_w + gap)
        pdf.setFillColor(PALE)
        pdf.roundRect(x, flow_y - box_h, box_w, box_h, 5, fill=1, stroke=0)
        pdf.setFillColor(DARK)
        pdf.setFont("VeraBMBold", 8)
        pdf.drawCentredString(x + box_w / 2, flow_y - 16, heading)
        pdf.setFont("VeraBM", 7.5)
        pdf.setFillColor(MUTED)
        pdf.drawCentredString(x + box_w / 2, flow_y - 30, detail)

    y = section(pdf, "Organización y responsabilidades", MARGIN, flow_y - box_h - 15, PAGE_WIDTH - 2 * MARGIN)
    table_widths = [1.55 * inch, PAGE_WIDTH - 2 * MARGIN - 1.55 * inch]
    for row, is_header in [
        (("Componente", "Responsabilidad"), True),
        (
            ("PHP orientado a objetos", "Configuración, controladores, repositorios, validadores y seguridad separados."),
            False,
        ),
        (
            ("PDO y MySQL", "Consultas parametrizadas para tiendas, títulos, editoriales y administración."),
            False,
        ),
        (
            ("Interfaz", "Dashboard adaptable con Inicio, Tiendas y Títulos; formularios CRUD y selector de editorial."),
            False,
        ),
        (
            ("Base de datos", "Importación acotada para publicadores, tiendas, títulos y bookmanager_admins, con datos de muestra."),
            False,
        ),
    ]:
        y = draw_table_row(pdf, MARGIN, y, table_widths, row, is_header)

    y = section(pdf, "Seguridad", MARGIN, y - 10, PAGE_WIDTH - 2 * MARGIN)
    paragraph(
        pdf,
        "Contraseñas con password_hash; sesiones endurecidas; CSRF; validación y escape HTML; "
        "mutaciones solo por POST. La configuración inicial exige un secreto de un solo uso "
        "de 32 caracteres o más.",
        MARGIN,
        y,
        PAGE_WIDTH - 2 * MARGIN,
    )
    page_chrome(pdf, 1)
    pdf.showPage()

    # Page 2: remote application evidence and acceptance results.
    pdf.setFillColor(DARK)
    pdf.setFont("VeraBMBold", 20)
    pdf.drawString(MARGIN, 745, "Aplicación publicada y CRUD remoto")
    paragraph(
        pdf,
        'Capturas reales de <link href="https://juliorijo.alwaysdata.net/">'
        "juliorijo.alwaysdata.net</link>, tomadas el 03/12/2026 con autorización del propietario. "
        "La sesión administrativa se abrió directamente en el sitio publicado.",
        MARGIN,
        725,
        PAGE_WIDTH - 2 * MARGIN,
        SMALL,
    )
    half_width = (PAGE_WIDTH - 2 * MARGIN - 18) / 2
    image_height = 350
    top1 = 686
    draw_screenshot(pdf, "inicio.png", "Inicio remoto: 7 tiendas y 18 títulos.", MARGIN, top1, half_width, image_height)
    draw_screenshot(
        pdf,
        "titulos.png",
        "Catálogo remoto de títulos y publicadores.",
        MARGIN + half_width + 18,
        top1,
        half_width,
        image_height,
    )
    y = section(pdf, "Prueba de aceptación en producción", MARGIN, 300, PAGE_WIDTH - 2 * MARGIN)
    widths = [85, 220, PAGE_WIDTH - 2 * MARGIN - 305]
    for index, row in enumerate([
        ("Módulo", "Operaciones verificadas", "Resultado"),
        ("Tiendas", "Alta y lectura de ZQ43; cambio de nombre; baja y comprobación.", "CRUD correcto; quedan 7 tiendas."),
        ("Títulos", "Alta de ZQ0043; cambio de título, precio 12.50 a 19.95 y editorial 0736 a 0877; baja.", "CRUD correcto; quedan 18 títulos."),
    ]):
        y = draw_table_row(pdf, MARGIN, y, widths, row, index == 0)
    paragraph(
        pdf,
        "Las operaciones se ejecutaron desde los formularios HTTPS con registros temporales, "
        "eliminados al terminar. No se modificaron las semillas. La base conserva 3 publicadores, "
        "7 tiendas, 18 títulos y 1 administrador. La configuración inicial quedó cerrada. "
        "Las capturas adicionales y el detalle de la prueba están en el repositorio.",
        MARGIN,
        y - 12,
        PAGE_WIDTH - 2 * MARGIN,
        SMALL,
    )
    page_chrome(pdf, 2)
    pdf.showPage()

    # Page 3: genuine hosting and database panel screenshots.
    pdf.setFillColor(DARK)
    pdf.setFont("VeraBMBold", 22)
    pdf.drawString(MARGIN, 745, "Hosting y base de datos remota")
    paragraph(
        pdf,
        "Se utilizó alwaysdata como hosting similar al permitido en la consigna. "
        "Las capturas no muestran contraseñas ni secretos de configuración.",
        MARGIN,
        725,
        PAGE_WIDTH - 2 * MARGIN,
        SMALL,
    )
    paragraph(
        pdf,
        'Código fuente, README y evidencias: <link href="https://github.com/juliorijo/bookmanager">'
        "https://github.com/juliorijo/bookmanager</link>.",
        MARGIN,
        690,
        PAGE_WIDTH - 2 * MARGIN,
    )
    draw_screenshot(
        pdf, "alwaysdata-sitio.png",
        "Panel alwaysdata: sitio juliorijo.alwaysdata.net de tipo PHP.",
        MARGIN, 655, PAGE_WIDTH - 2 * MARGIN, 200,
        crop=(0, 435, 985, 1030),
    )
    draw_screenshot(
        pdf, "phpmyadmin-tablas.png",
        "phpMyAdmin remoto: cuatro tablas; 1 administrador, 3 publicadores, 7 tiendas y 18 títulos.",
        MARGIN, 420, PAGE_WIDTH - 2 * MARGIN, 245,
        crop=(0, 0, 1005, 470),
    )
    paragraph(
        pdf,
        "<b>Despliegue:</b> archivos enviados por FTP con TLS; raíz web limitada a "
        "bookmanager-alwaysdata/public. Credenciales suministradas mediante variables de entorno; "
        "errores detallados desactivados y registro de errores habilitado. El propietario retiró "
        "el secreto inicial tras crear el administrador.",
        MARGIN,
        135,
        PAGE_WIDTH - 2 * MARGIN,
        SMALL,
    )
    paragraph(
        pdf,
        "Capturas recortadas únicamente para enfocar los paneles; originales disponibles en "
        "docs/capturas-remotas/. El acceso de evaluación a la aplicación se comparte por canal "
        "privado, nunca mediante credenciales de hosting o MySQL.",
        MARGIN,
        75,
        PAGE_WIDTH - 2 * MARGIN,
        SMALL,
    )
    page_chrome(pdf, 3)
    pdf.save()
    print(OUTPUT)


if __name__ == "__main__":
    build()
