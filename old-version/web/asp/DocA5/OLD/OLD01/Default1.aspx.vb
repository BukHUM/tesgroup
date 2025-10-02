
Imports System.Data
Imports System.Drawing
Imports System.IO

Partial Class DocA5_Default1
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            hidUID.Value = "TESD039"
            'Dim m_Bitmap As New Bitmap(400, 600)
            'Dim Point As New PointF(0, 0)
            'Dim maxSize As New System.Drawing.SizeF(500, 500)
            'HtmlRenderer.HtmlRender.Render(Graphics.FromImage(m_Bitmap), "<html><body><p>This is a shitty html code</p><p>This is another html line</p></body>", Point, maxSize)
            'm_Bitmap.Save(@"C:\Test.png", ImageFormat.Png)
        End If
    End Sub

    Protected Sub ExportToImage(sender As Object, e As EventArgs) Handles btnExport.Click
        'Dim base64 As String = Request.Form(hfImageData.UniqueID)
        Dim base64 As String = Request.Form(hfImageData.UniqueID).Split(",")(1)

        Dim bytes As Byte() = Convert.FromBase64String(base64)
        Dim filePath As String = Server.MapPath(".") & "\imgs\" & hidUID.Value
        If Not System.IO.Directory.Exists(filePath) Then
            System.IO.Directory.CreateDirectory(filePath)
        End If
        filePath &= "\doc011.png"
        ' ' 'Dim filePath As String = Server.MapPath(".") & "\imgs\" & hidUID.Value & "\doc011.png"
        'File.WriteAllBytes(filePath, Convert.FromBase64String(base64))

        Dim Image As Image
        Dim ms As New MemoryStream(bytes)
        Image = Image.FromStream(ms)
        Image.Save(filePath, System.Drawing.Imaging.ImageFormat.Png)


        Response.Clear()
        Response.ContentType = "image/png"
        Response.AddHeader("Content-Disposition", "attachment filename=HTML.png")
        Response.Buffer = True
        Response.Cache.SetCacheability(HttpCacheability.NoCache)
        Response.BinaryWrite(bytes)
        Response.End()
    End Sub
End Class
