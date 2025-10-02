Imports System.Drawing
Imports System.IO
Imports iTextSharp.text
Imports iTextSharp.text.pdf
Imports iTextSharp.tool.xml
Imports QRCoder
Imports Rectangle = System.Drawing.Rectangle

Public Class WebForm4
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        If Not IsPostBack Then
            LOAD_DATA()
        End If
    End Sub


    Private Sub LOAD_DATA()
        'Dim id As String = Request.QueryString("id") & ""
        'Dim qr As String = Request.QueryString("qr") & ""
        Dim car_no As String = Session("car_no") & ""
        Dim qr As String = Session("qr") & ""
        Dim buy_id As String = Session("buy_id") & ""
        Session.Remove("car_no")
        Session.Remove("qr")
        Session.Remove("buy_id")

        'buy_id = 36
        'car_no = "08-6619"

        If car_no & qr & buy_id = "" Then Exit Sub
        If car_no <> "" Then car_no = car_no.Replace(",", "','")
        Dim SQL As String = "select qrcode,car_no from tb_car where car_no in ('" & car_no & "') and inactive = 0"
        If qr <> "" Then
            Dim dtTMP As DataTable = Utilities.CONNECTDATABASE("select * from tb_qrcode_pre_fix where inactive = 0 and qrcode_pre_fix_code = 'car'")
            If dtTMP.Rows.Count > 0 Then
                Dim prefix As String = "'" & dtTMP.Rows(0)("qrcode_pre_fix_id") & "-" '  "'01-"
                Dim arr As String() = qr.Split(",")
                qr = ""
                For a = 0 To arr.Length - 1
                    If qr <> "" Then qr &= ","
                    qr &= prefix & Val(arr(a)).ToString("0000000") & "'"
                Next
            End If
            SQL = "select qrcode,car_no from tb_car where qrcode in (" & qr & ") and inactive = 0"
        End If

        If buy_id <> "" Then SQL = "select qrcode,car_no from tb_car where buy_id = " & buy_id & " and inactive = 0"


        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)
        If dt.Rows.Count <= 0 Then Exit Sub

        'Dim dt As New DataTable
        'dt.Columns.Add("QRCODE")
        'For x = 0 To 50
        '    dt.Rows.Add("01-" & x.ToString("0000000"))
        'Next


        Dim dtCOL As New DataTable
        dtCOL.Columns.Add("COL_ID1")
        dtCOL.Columns.Add("COL_ID2")
        dtCOL.Columns.Add("COL_ID3")

        dtCOL.Columns.Add("COL_URL1")
        dtCOL.Columns.Add("COL_URL2")
        dtCOL.Columns.Add("COL_URL3")

        Dim html As String = "<style>table {border-collapse: collapse;} td {border:solid 1px #ededed;padding:0px; height:7.423cm; width:6.94cm;} img {width:180px;}" &
                            ".center {text-align:center;} .title-1 {font-weight:bold;font-size:16pt;} .detail-1 {font-weight:bold;font-size:13pt;padding-top:10px;}" &
                            ".detail-2 {font-weight:bold;font-size:10pt;padding-top:5px;}</style> <table>"
        Dim i As Integer
        Dim rows As Double = dt.Rows.Count - 1
        'MsgBox(rows)
        For i = 0 To rows
            'Dim tmp As String = "<style>td { border:solid 1px #e2e2e2; }</style> <table><tr><td>COL1</td><td>COL2</td><td>COL3</td>"
            Dim COL_ID1 As String = ""
            Dim COL_ID2 As String = ""
            Dim COL_ID3 As String = ""

            Dim COL_CARNO1 As String = ""
            Dim COL_CARNO2 As String = ""
            Dim COL_CARNO3 As String = ""

            Dim COL_URL1 As String = ""
            Dim COL_URL2 As String = ""
            Dim COL_URL3 As String = ""

            Dim html1 As String = ""
            Dim html2 As String = ""
            Dim html3 As String = ""

            If i <= rows Then COL_ID1 = dt.Rows(i)("QRCODE") & "" : COL_CARNO1 = dt.Rows(i)("CAR_NO") & "" : i += 1
            If i <= rows Then COL_ID2 = dt.Rows(i)("QRCODE") & "" : COL_CARNO2 = dt.Rows(i)("CAR_NO") & "" : i += 1
            If i <= rows Then COL_ID3 = dt.Rows(i)("QRCODE") & "" : COL_CARNO3 = dt.Rows(i)("CAR_NO") & ""

            If COL_ID1 <> "" Then COL_URL1 = SAVE_IMAGE_QRCODE(COL_ID1)
            If COL_ID2 <> "" Then COL_URL2 = SAVE_IMAGE_QRCODE(COL_ID2)
            If COL_ID3 <> "" Then COL_URL3 = SAVE_IMAGE_QRCODE(COL_ID3)

            If COL_URL1 <> "" Then html1 = getHTML(COL_ID1, COL_CARNO1)
            If COL_URL2 <> "" Then html2 = getHTML(COL_ID2, COL_CARNO2)
            If COL_URL3 <> "" Then html3 = getHTML(COL_ID3, COL_CARNO3)

            html &= "<tr><td>" & html1 & "</td><td>" & html2 & "</td><td>" & html3 & "</td></tr>"
        Next

        html &= "</table>"
        LOAD_PDF(html)
    End Sub

    Private Function getHTML(QRCODE_ID As String, CAR_NO As String) As String
        Dim host As String = Utilities.host_pdf
        Dim URL As String = host & "/pdf_car/qrcodes/" & QRCODE_ID & ".png"
        Dim html As String = ""
        'html &= "<div style='float:left;width:7cm;height:7cm;text-align:center;border:solid 1px #f7f7f7;'>"
        html &= "<div class='center'>"
        html &= "<div class='title-1'>T.E.S.GROUP</div>"
        html &= "<img src='" & URL & "' />"
        'html &= "<div style='font-weight:bold;font-size:8pt;'>" & URL & "</div>"
        html &= "<div class='detail-1'>QRCODE :&nbsp;" & QRCODE_ID & "</div>"
        html &= "<div class='detail-2'>CAR-NO :&nbsp;" & CAR_NO & "</div>"
        html &= "</div>"
        Return html
    End Function

    Private Function SAVE_IMAGE_QRCODE(QRCODE_ID As String) As String
        Dim qrGenerator = New QRCodeGenerator()
        Dim qrCodeData As QRCodeData = qrGenerator.CreateQrCode(QRCODE_ID, QRCodeGenerator.ECCLevel.Q) 'ECCLevel.Q
        Dim qrCode As QRCode = New QRCode(qrCodeData)
        Dim qrCodeImage As Bitmap = qrCode.GetGraphic(10)



        Dim bm As Bitmap = qrCodeImage
        Dim x As Int32 = 180
        Dim y As Int32 = 180
        Dim width As Integer = Val(x)
        Dim height As Integer = Val(y)
        Dim thumb As New Bitmap(width, height)
        Dim g As Graphics = Graphics.FromImage(thumb)
        g.InterpolationMode = Drawing2D.InterpolationMode.HighQualityBicubic
        g.DrawImage(bm, New Rectangle(-22, -22, width + 22, height + 22), New Rectangle(0, 0, bm.Width - 30, bm.Height - 30), GraphicsUnit.Pixel)
        g.Dispose()



        Dim host As String = Utilities.host_pdf
        Dim URL As String = host & "/pdf_car/qrcodes/" & QRCODE_ID & ".png"
        Dim SAVETO As String = Server.MapPath(".") & "/qrcodes/" & QRCODE_ID & ".png"
        'qrCodeImage.Save(SAVETO, System.Drawing.Imaging.ImageFormat.Png)
        thumb.Save(SAVETO, System.Drawing.Imaging.ImageFormat.Png)
        Return URL
    End Function

    Private Sub LOAD_PDF(html As String)
        Dim HTMLContent As String = html 'hidHTML.Value
        Response.Clear()
        Response.ContentType = "application/pdf"
        Response.AddHeader("content-dispositon", "attachment:filename=QRCODE.pdf")
        Response.Cache.SetCacheability(HttpCacheability.NoCache)

        Dim sr As New StringReader(HTMLContent)
        Dim pdfDoc As New Document(PageSize.A4, 0.0F, 0.0F, 0.0F, 0.0F)
        Dim writer As PdfWriter = PdfWriter.GetInstance(pdfDoc, Response.OutputStream)
        pdfDoc.Open()
        XMLWorkerHelper.GetInstance().ParseXHtml(writer, pdfDoc, sr)
        pdfDoc.Close()
        Response.Write(pdfDoc)
        Response.End()
    End Sub



End Class
