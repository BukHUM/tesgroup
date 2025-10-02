Imports System.Drawing
Imports System.Drawing.Imaging
Imports System.IO
Imports iTextSharp.text
Imports iTextSharp.text.pdf
Imports QRCoder

Public Class WebForm1
    Inherits System.Web.UI.Page
    Const A4Scale As Double = 72 / 2.538461 / 10 ' = 28.3636423801 = 1cm. , 28.3636423801 / 10 = 1mm.
    Dim doc As Document = New Document(PageSize.A4, 0.0F, 0.0F, 0.0F, 0.0F)
    Dim writer As PdfWriter
    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        'If Not IsPostBack Then
        writer = PdfWriter.GetInstance(doc, Response.OutputStream)
        LOAD_DATA()
        'End If
    End Sub




    Private Sub LOAD_DATA()
        Dim NO As Long = 10 'Convert.ToInt32(Request.QueryString("n") & "")
        Dim QTY As Long = 5 'Convert.ToInt32(Request.QueryString("q") & "")





        Dim FROM_QRCODE As String = "01-" & Right("0000000" & NO, 7)
        Dim TO_QRCODE As String = "01-" & Right("0000000" & (NO + QTY), 7)

        Dim SQL As String = "select qrcode from tb_tank_qrcde where (qrcode >= '" & FROM_QRCODE & "' and qrcode <= '" & TO_QRCODE & "') and inactive = 0"
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        Dim dtCOL As New DataTable
        dtCOL.Columns.Add("COL1")
        dtCOL.Columns.Add("COL2")
        dtCOL.Columns.Add("COL3")
        Dim i As Integer
        Dim rows As Double = dt.Rows.Count - 1
        For i = 0 To rows
            Dim dataCOL1 As String = ""
            Dim dataCOL2 As String = ""
            Dim dataCOL3 As String = ""
            If i <= rows Then dataCOL1 = dt.Rows(i)("QRCODE") & "" : i += 1
            If i <= rows Then dataCOL2 = dt.Rows(i)("QRCODE") & "" : i += 1
            If i <= rows Then dataCOL3 = dt.Rows(i)("QRCODE") & ""
            dtCOL.Rows().Add(dataCOL1, dataCOL2, dataCOL3)
        Next



        Response.ContentType = "application/pdf"
        Response.AddHeader("content-dispositon", "attachment:filename=payin.pdf")
        Response.Cache.SetCacheability(HttpCacheability.NoCache)


        Dim PdfWriter1 = PdfWriter.GetInstance(doc, Response.OutputStream)


        doc.Open()

        Try
            'jpg.SetAbsolutePosition(0, 20)
            'doc.Add(jpg)

            Dim paragraph As Paragraph = New Paragraph()
            paragraph.Add("")
            doc.Add(paragraph)

            Dim myColor As BaseColor = BaseColor.BLACK

            For i = 0 To dtCOL.Rows.Count - 1
                Dim QRCODE1 As String = dtCOL.Rows(i)("COL1") & ""
                Dim QRCODE2 As String = dtCOL.Rows(i)("COL2") & ""
                Dim QRCODE3 As String = dtCOL.Rows(i)("COL3") & ""

                Dim table As PdfPTable = New PdfPTable(3)
                table.WidthPercentage = 100
                table.DefaultCell.Border = iTextSharp.text.Rectangle.NO_BORDER

                table.AddCell(txtCELL(QRCODE1))
                table.AddCell(QrCodeCELL(QRCODE2))
                table.AddCell(QrCodeCELL(QRCODE3))
                doc.Add(table)
            Next


            doc.NewPage()
            'paragraph.Add("123")
            'paragraph.Add("456")
            'doc.Add(paragraph)

            'Dim table As PdfPTable = New PdfPTable(3)
            'table.WidthPercentage = 100
            'table.DefaultCell.Border = iTextSharp.text.Rectangle.NO_BORDER
            ''Dim cell As PdfPCell = New PdfPCell(New Phrase("Header spanning 3 columns"))
            ''cell.Colspan = 3
            ''cell.HorizontalAlignment = 1
            ''table.AddCell(cell)

            'table.AddCell(IMG_QRCODE("Col 1 Row 1"))
            'table.AddCell("Col 2 Row 1")
            'table.AddCell("Col 3 Row 1")


            'table.AddCell("Col 3 Row 1")
            'table.AddCell("Col 4 Row 1")


            'doc.Add(table)



        Catch ex As Exception
            MsgBox(ex.Message)
        Finally
            doc.Close()
        End Try

        Response.Write(doc)
        Response.End()

        ' https:'www.youtube.com/watch?v=fA0COFD3OQ8
    End Sub

    Private Function txtCELL(text As String) As PdfPCell
        Dim cell As PdfPCell = New PdfPCell(New Phrase(text))
        cell.UseVariableBorders = True
        cell.BorderWidth = 0.1
        cell.BorderColor = BaseColor.LIGHT_GRAY
        Return cell
    End Function

    Private Function QrCodeCELL(text As String) As PdfPCell
        Dim cell As PdfPCell = New PdfPCell(New Phrase(text))
        cell.UseVariableBorders = True
        cell.BorderWidth = 0.1
        cell.BorderColor = BaseColor.LIGHT_GRAY
        'cell.AddElement(IMG_QRCODE(text))

        Dim table As PdfPTable = New PdfPTable(1)
        table.WidthPercentage = 100
        table.DefaultCell.BackgroundColor = BaseColor.RED
        table.DefaultCell.Border = iTextSharp.text.Rectangle.NO_BORDER

        'Dim paragraph As Paragraph = New Paragraph()
        Dim cell1 As PdfPCell = New PdfPCell(New Phrase(text))
        cell1.HorizontalAlignment = PdfPCell.ALIGN_CENTER
        cell1.Border = iTextSharp.text.Rectangle.NO_BORDER
        Dim cell2 As PdfPCell = New PdfPCell(New Phrase("T.E.S.GROUP"))
        cell2.HorizontalAlignment = PdfPCell.ALIGN_CENTER
        cell2.Border = iTextSharp.text.Rectangle.NO_BORDER

        Dim cell3 As PdfPCell = New PdfPCell(New Phrase(""))
        cell3.AddElement(New Chunk(IMG_QRCODE(text), 0, 0))
        cell3.HorizontalAlignment = PdfPCell.ALIGN_CENTER
        cell3.Border = iTextSharp.text.Rectangle.NO_BORDER

        table.AddCell(cell2)
        table.AddCell(cell3)
        table.AddCell(cell1)
        cell.AddElement(table)

        Return cell
    End Function

    Private Function IMG_QRCODE(text As String) As iTextSharp.text.Image
        Dim qrGenerator = New QRCodeGenerator()
        Dim QRCodeData = qrGenerator.CreateQrCode(text, QRCodeGenerator.ECCLevel.Q)
        Dim qrCode = New QRCode(QRCodeData)
        Dim qrCodeImage As Bitmap = qrCode.GetGraphic(1)
        Dim MS As MemoryStream = New MemoryStream()
        qrCodeImage.Save(MS, ImageFormat.Gif)
        Dim base64Data = Convert.ToBase64String(MS.ToArray())
        Dim imageBytes As Byte() = Convert.FromBase64String(base64Data)
        'Dim strImageQRCODE As String = "data:image/gif;base64," + base64Data
        Dim IMG_QR As iTextSharp.text.Image = iTextSharp.text.Image.GetInstance(imageBytes)
        'IMG_QR.SetAbsolutePosition(A4Scale * x, (A4Scale * 287) - (A4Scale * y))
        IMG_QR.ScaleAbsolute(185.0F, 185.0F)
        Return IMG_QR
    End Function



    Private Function textPDF(txt As String, fontSize As Byte, fontBOLD As Boolean, Color As iTextSharp.text.BaseColor, Align As String, paddLeft As Integer, paddRight As Integer) As Paragraph
        Dim pg As Paragraph = New Paragraph()
        'If Align.Trim.ToUpper = "LEFT" Then pg.SetAlignment(Align.Trim.ToLower)
        'If Align.Trim.ToUpper = "RIGHT" Then pg.SetAlignment(Align.Trim.ToLower)

        'Dim newFont As BaseFont = BaseFont.CreateFont("C:\WINDOWS\Fonts\micross.ttf", BaseFont.IDENTITY_H, BaseFont.NOT_EMBEDDED)
        'Dim newFont As BaseFont = BaseFont.CreateFont("C:\WINDOWS\Fonts\micross.ttf", BaseFont.IDENTITY_H, BaseFont.EMBEDDED)
        Dim newFont As BaseFont = BaseFont.CreateFont(Server.MapPath(".") & "\LeelaUIb.ttf", BaseFont.IDENTITY_H, BaseFont.EMBEDDED)

        Dim fontPG As iTextSharp.text.Font = New iTextSharp.text.Font(newFont, fontSize, fontBOLD, Color)
        Dim phraseText As Phrase = New Phrase(Space(paddLeft) & txt & Space(paddRight), fontPG)
        pg.Add(phraseText)
        Return pg
    End Function


    Private Function newLINE(line As Byte) As Paragraph
        Dim ln As String = ""
        For i = 0 To line - 1
            ln &= vbNewLine
        Next
        Return New Paragraph(ln, FontFactory.GetFont("arial", 1))
    End Function
End Class



