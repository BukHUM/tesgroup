
Partial Class REPORTS_DOCA5_doc_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Dim DOC As String = Request.QueryString("doc") & ""
            Dim NO As String = Request.QueryString("no") & ""
            If DOC.Trim = "" Then Exit Sub
            If NO.Trim = "" Then Exit Sub
            Dim PATH As String = Server.MapPath("..\..\..\") & "DocA5\imgs\" & Val(NO).ToString("000000000")
            Dim imgPATH As String = PATH & "\" & DOC & ".png"
            If System.IO.File.Exists(imgPATH) Then
                Dim bytes As Byte() = System.IO.File.ReadAllBytes(imgPATH)
                Dim base64String As String = "data:image/png;base64," & Convert.ToBase64String(bytes, 0, bytes.Length)
                Image1.ImageUrl = base64String
            End If
        End If
    End Sub
End Class
