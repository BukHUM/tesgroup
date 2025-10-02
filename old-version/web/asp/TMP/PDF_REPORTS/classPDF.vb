Imports System.Drawing
Imports System.IO
Imports iTextSharp.text
Imports iTextSharp.text.pdf
Imports iTextSharp.tool.xml
Imports QRCoder
Imports Font = iTextSharp.text.Font

Public Class classPDF
    Public Shared ReadOnly PageMaxWidth = 575.0F
    Public Structure BorderCell
        Public VALUE_TOP As Single
        Public VALUE_BOTTOM As Single
        Public VALUE_LEFT As Single
        Public VALUE_RIGHT As Single
        Public VALUE_COLOR As BaseColor
        Public Sub SET_BORDER_CELL(widthTop As Byte, widthBottom As Byte, widthLeft As Byte, widthRight As Byte, Color As BaseColor)
            VALUE_TOP = widthTop
            VALUE_BOTTOM = widthBottom
            VALUE_LEFT = widthLeft
            VALUE_RIGHT = widthRight
            VALUE_COLOR = Color
        End Sub
    End Structure

    Public Structure PARAMS
        Public PARAM_REPORT_ID As String
        Public PARAM_FDATE As String
        Public PARAM_TDATE As String
        Public PARAM_HOSPITAL_ID As String
        Public PARAM_FACTORY_ID As String
        Public PARAM_EMP_ID As String
    End Structure

    Public Shared Function PAGE_HEADER(report_title As String, table As PdfPTable) As PdfPTable
        Dim cell As PdfPCell = New PdfPCell
        Dim fontSize As Byte
        fontSize = 14
        Dim borderCell As New PDF.classPDF.BorderCell
        borderCell.SET_BORDER_CELL(0, 0, 0, 0, BaseColor.WHITE)
        cell = fnTextCell("THAI ENVIRONMENT SYSTEMS LTD., PART.", fnFontLeelaw, fontSize, Font.BOLD, BaseColor.BLACK, Element.ALIGN_LEFT, 10, borderCell) : cell.Colspan = 1 : table.AddCell(cell) : fontSize = 7
        cell = fnTextCell("112/45 Moo 6, Bangchak, Phrapradaeng, SamutPrakan 10130 Thailand", fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_LEFT, 10, borderCell) : cell.Colspan = 1 : table.AddCell(cell)
        cell = fnTextCell("TEL : (02)817-5950-3   FAX : (02)817-7183   E-MAIL : eqm@thaien.co.th", fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_LEFT, 5, borderCell) : cell.Colspan = 1 : table.AddCell(cell)
        cell = fnTextCell(" ", fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_LEFT, 1, borderCell) : cell.Colspan = 1 : cell.BorderWidthBottom = 1 : cell.BorderColorBottom = BaseColor.GRAY : table.AddCell(cell) : fontSize = 14
        cell = fnTextCell("โครงการบริหารจัดการมูลฝอยติดเชื้อ (โรงพยาบาล)", fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 15, borderCell) : cell.Colspan = 1 : table.AddCell(cell) : fontSize = 11
        cell = fnTextCell(report_title, fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 10, borderCell) : cell.Colspan = 1 : table.AddCell(cell)
        Return table
    End Function






    Public Shared Function fnCellPG(txt As String, fontName As BaseFont, fontSize As Byte, fontBOLD As Integer, Color As BaseColor, Alignment As Integer, line As Boolean, border As BorderCell) As PdfPCell
        'Dim newFont As BaseFont = BaseFont.CreateFont(path_font() & "\LeelaUIb.ttf", BaseFont.IDENTITY_H, BaseFont.EMBEDDED)
        Dim fontPG As Font = New Font(fontName, fontSize, Font.NORMAL, Color)
        If txt = "" And line = True Then txt = " "
        Dim pg As Paragraph = New Paragraph(New Phrase(txt, fontPG))
        pg.Alignment = Alignment
        pg.Leading = 10
        Dim cell As PdfPCell = New PdfPCell
        cell.AddElement(pg)
        cell.AddElement(fnNewLINE(3))
        pg = New Paragraph(New Phrase(""))
        If line = True Then pg = New Paragraph(New Phrase("............................................................................................................................"))
        pg.Leading = 0
        cell.AddElement(pg)
        cell.BorderWidthBottom = border.VALUE_BOTTOM
        cell.BorderWidthTop = border.VALUE_TOP
        cell.BorderWidthLeft = border.VALUE_LEFT
        cell.BorderWidthRight = border.VALUE_RIGHT
        Return cell
    End Function


    Public Shared Function fnTextCell(txt As String, fontName As BaseFont, fontSize As Byte, fontBOLD As Integer, Color As BaseColor, Alignment As Integer, Leading As Single, border As BorderCell) As PdfPCell
        Dim cell As PdfPCell = New PdfPCell
        'Dim newFont As BaseFont = BaseFont.CreateFont(path_font() & "\LeelaUIb.ttf", BaseFont.IDENTITY_H, BaseFont.EMBEDDED)
        Dim fontPG As Font = New Font(fontName, fontSize, fontBOLD, Color)
        Dim pg As Paragraph = New Paragraph(New Phrase(txt, fontPG))
        pg.Alignment = Alignment
        pg.Leading = Leading
        cell.AddElement(pg)
        cell.BorderWidthBottom = border.VALUE_BOTTOM
        cell.BorderWidthTop = border.VALUE_TOP
        cell.BorderWidthLeft = border.VALUE_LEFT
        cell.BorderWidthRight = border.VALUE_RIGHT

        cell.BorderColorTop = border.VALUE_COLOR
        cell.BorderColorBottom = border.VALUE_COLOR
        cell.BorderColorLeft = border.VALUE_COLOR
        cell.BorderColorRight = border.VALUE_COLOR

        Return cell 'textCell(txt, fontSize, fontBOLD, Color, Alignment)
    End Function
    Public Shared Function fnNewLINE(line As Byte) As Paragraph
        Dim PG As New Paragraph
        'line = 0
        'For i = 0 To line
        Dim line_ As New Phrase(vbNewLine, New Font(1))
        PG.Add(line_)
        'Next
        PG.Leading = line
        Return PG
    End Function
    Public Shared Function fnTextPG(txt As String, fontName As BaseFont, fontSize As Byte, fontBOLD As Integer, Color As BaseColor, Align As Integer, paddLeft As Integer, paddRight As Integer, Leading As Single) As Paragraph
        Dim PG As New Paragraph
        'Dim newFont As BaseFont = BaseFont.CreateFont(path_font() & "\LeelaUIb.ttf", BaseFont.IDENTITY_H, BaseFont.EMBEDDED)
        Dim txt_ As New Phrase(Space(paddLeft) & txt & Space(paddRight), New Font(fontName, fontSize, fontBOLD, Color))
        PG.Add(txt)
        PG.Alignment = Align
        PG.Leading = Leading
        Return PG
    End Function
    Public Shared Function fnFormatDATE(YYYYMMDD As String) As String
        Dim YYYY As String = Left(YYYYMMDD, 4)
        Dim MM As String = Right(Left(YYYYMMDD, 6), 2)
        Dim DD As String = Right(YYYYMMDD, 2)
        Return DD & "/" & MM & "/" & YYYY
    End Function
    Public Shared Function fnPath_font() As String
        Return HttpContext.Current.Server.MapPath("\\.\\.\fonts")
    End Function
    Public Shared Function fnFontLeelaw() As BaseFont
        Return BaseFont.CreateFont(fnPath_font() & "\leelawad.ttf", BaseFont.IDENTITY_H, BaseFont.EMBEDDED)
    End Function
    Public Shared Function fnFontMSSan() As BaseFont
        Return BaseFont.CreateFont(fnPath_font() & "\micross.ttf", BaseFont.IDENTITY_H, BaseFont.EMBEDDED)
    End Function
    Public Shared Function fnFontTahoma() As BaseFont
        Return BaseFont.CreateFont(fnPath_font() & "\tahoma.ttf", BaseFont.IDENTITY_H, BaseFont.EMBEDDED)
    End Function
End Class
