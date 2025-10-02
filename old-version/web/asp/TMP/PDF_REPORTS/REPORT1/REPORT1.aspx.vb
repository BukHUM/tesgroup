Imports System.Drawing
Imports System.IO
Imports iTextSharp.text
Imports iTextSharp.text.pdf
Imports Font = iTextSharp.text.Font


Public Class REPORTS_REPORT1
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Dim P As New PDF.classPDF.PARAMS
            P = Session("PARAMS")
            OPEN_PDF()
        End If
    End Sub

    Private Sub OPEN_PDF()
        Response.Clear()
        Response.ContentType = "application/pdf"
        Response.AddHeader("content-dispositon", "attachment:filename=REPORT1.pdf")
        Response.Cache.SetCacheability(HttpCacheability.NoCache)

        Dim doc As New Document(PageSize.A4, 0.0F, 0.0F, 0.0F, 0.0F)
        Dim PdfWriter1 = PdfWriter.GetInstance(doc, Response.OutputStream)
        doc.Open()
        doc = CREATE_PDF(doc)
        doc.Close()
        Response.Write(doc)
        Response.End()
    End Sub

    Private Function CREATE_PDF(doc As Document) As Document
        doc.NewPage()
        doc.Add(classPDF.fnNewLINE(10))
        Dim table As PdfPTable = New PdfPTable(1)
        table.TotalWidth = classPDF.PageMaxWidth
        table.LockedWidth = True
        table.HorizontalAlignment = 1
        table.DefaultCell.Border = iTextSharp.text.Rectangle.NO_BORDER
        'Dim widths = {1.1F, 0.3F, 0.8F}
        Dim widths = {1.0F}
        table.SetWidths(widths)

        table = classPDF.PAGE_HEADER("ใบตรวจรับน้ำหนักมูลฝอยติดเชื้อ ของ คณะทันตแพทย์ศาสตร์ มหาวิทยาลัยนเรศวร", table)
        doc.Add(table)
        doc.Add(classPDF.fnNewLINE(8))
        table = DETAIL_TO_TABLE()
        doc.Add(table)
        doc.Add(classPDF.fnNewLINE(50))
        table = LINE_SIGN_TO_TABLE()
        doc.Add(table)

        Return doc
    End Function

    Private Function DETAIL_TO_TABLE() As PdfPTable
        Dim table As PdfPTable = New PdfPTable(7)
        table.TotalWidth = classPDF.PageMaxWidth - 25.0F
        table.LockedWidth = True
        table.HorizontalAlignment = 1
        table.DefaultCell.Border = iTextSharp.text.Rectangle.NO_BORDER
        Dim widths = {0.3F, 0.8F, 1.2F, 0.7F, 1.0F, 1.0F, 2.0F}
        'Dim widths = {1.0F}
        table.SetWidths(widths)

        Dim cell As PdfPCell = New PdfPCell
        Dim fontSize As Byte
        fontSize = 9

        Dim borderCell1 As New PDF.classPDF.BorderCell
        borderCell1.SET_BORDER_CELL(1, 1, 1, 0, BaseColor.GRAY)
        Dim borderCell2 As New PDF.classPDF.BorderCell
        borderCell2.SET_BORDER_CELL(1, 1, 1, 1, BaseColor.GRAY)

        Dim borderCell3 As New PDF.classPDF.BorderCell
        borderCell3.SET_BORDER_CELL(0, 1, 1, 0, BaseColor.GRAY)
        Dim borderCell4 As New PDF.classPDF.BorderCell
        borderCell4.SET_BORDER_CELL(0, 1, 1, 1, BaseColor.GRAY)

        cell = classPDF.fnTextCell("ลำดับ", classPDF.fnFontLeelaw, fontSize, Font.BOLD, BaseColor.BLACK, Element.ALIGN_CENTER, 12, borderCell1) : cell.BorderWidthBottom = 1 : cell.PaddingBottom = 8 : table.AddCell(cell)
        cell = classPDF.fnTextCell("วันที่", classPDF.fnFontLeelaw, fontSize, Font.BOLD, BaseColor.BLACK, Element.ALIGN_CENTER, 12, borderCell1) : table.AddCell(cell)
        cell = classPDF.fnTextCell("เอกสารอ้างอิง", classPDF.fnFontLeelaw, fontSize, Font.BOLD, BaseColor.BLACK, Element.ALIGN_CENTER, 12, borderCell1) : table.AddCell(cell)
        cell = classPDF.fnTextCell("น้ำหนัก" & vbNewLine & "ถัง(กก.)", classPDF.fnFontLeelaw, fontSize, Font.BOLD, BaseColor.BLACK, Element.ALIGN_CENTER, 8, borderCell1) : table.AddCell(cell)
        cell = classPDF.fnTextCell("น้ำหนัก" & vbNewLine & "มูลฝอย(กก.)", classPDF.fnFontLeelaw, fontSize, Font.BOLD, BaseColor.BLACK, Element.ALIGN_CENTER, 8, borderCell1) : table.AddCell(cell)
        cell = classPDF.fnTextCell("น้ำหนัก" & vbNewLine & "มูลฝอยรวมถัง(กก.)", classPDF.fnFontLeelaw, fontSize, Font.BOLD, BaseColor.BLACK, Element.ALIGN_CENTER, 8, borderCell1) : table.AddCell(cell)
        cell = classPDF.fnTextCell("หมายเหตุ", classPDF.fnFontLeelaw, fontSize, Font.BOLD, BaseColor.BLACK, Element.ALIGN_CENTER, 12, borderCell2) : table.AddCell(cell)


        fontSize = 8
        Dim rows As Integer = 20
        For i = 1 To rows
            cell = classPDF.fnTextCell(i, classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 3, borderCell3) : cell.PaddingTop = 6 : cell.PaddingBottom = 5 : table.AddCell(cell)
            cell = classPDF.fnTextCell("text2_" & i, classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 3, borderCell3) : cell.PaddingTop = 6 : cell.PaddingBottom = 5 : table.AddCell(cell)
            cell = classPDF.fnTextCell("text3_" & i, classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 3, borderCell3) : cell.PaddingTop = 6 : cell.PaddingBottom = 5 : table.AddCell(cell)
            cell = classPDF.fnTextCell("text4_" & i, classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 3, borderCell3) : cell.PaddingTop = 6 : cell.PaddingBottom = 5 : table.AddCell(cell)
            cell = classPDF.fnTextCell("text5_" & i, classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 3, borderCell3) : cell.PaddingTop = 6 : cell.PaddingBottom = 5 : table.AddCell(cell)
            cell = classPDF.fnTextCell("text6_" & i, classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 3, borderCell3) : cell.PaddingTop = 6 : cell.PaddingBottom = 5 : table.AddCell(cell)
            cell = classPDF.fnTextCell("text7_" & i, classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 3, borderCell4) : cell.PaddingTop = 6 : cell.PaddingBottom = 5 : table.AddCell(cell)
        Next

        Return table
    End Function


    Private Function LINE_SIGN_TO_TABLE() As PdfPTable
        Dim table As PdfPTable = New PdfPTable(2)
        table.TotalWidth = classPDF.PageMaxWidth - 25.0F
        table.LockedWidth = True
        table.HorizontalAlignment = 1
        table.DefaultCell.Border = iTextSharp.text.Rectangle.NO_BORDER
        Dim widths = {1.0F, 1.0F}
        'Dim widths = {1.0F}
        table.SetWidths(widths)

        Dim cell As PdfPCell = New PdfPCell
        Dim fontSize As Byte
        fontSize = 10

        Dim borderCell1 As New PDF.classPDF.BorderCell
        borderCell1.SET_BORDER_CELL(0, 0, 0, 0, BaseColor.WHITE)

        cell = classPDF.fnTextCell("............................................................................................" & vbNewLine & "ผู้จัดทำ", classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 12, borderCell1) : cell.BorderWidthBottom = 1 : cell.PaddingBottom = 8 : table.AddCell(cell)
        cell = classPDF.fnTextCell("............................................................................................" & vbNewLine & "ผู้ตรวจสอบ", classPDF.fnFontLeelaw, fontSize, Font.NORMAL, BaseColor.BLACK, Element.ALIGN_CENTER, 12, borderCell1) : cell.BorderWidthBottom = 1 : cell.PaddingBottom = 8 : table.AddCell(cell)

        Return table
    End Function







End Class
