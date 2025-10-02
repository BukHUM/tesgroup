Imports System.Data

Partial Class REPORTS_DOCA5_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            LOAD_DATA()
        End If
    End Sub

    Private Sub LOAD_DATA()
        Dim DOC_NO As String = Request.QueryString("doc") & ""
        Dim DOCA5 As String = Request.QueryString("a5") & ""
        Dim HOS As String = Request.QueryString("hs") & ""
        Dim FDATE As String = Request.QueryString("fd") & ""
        Dim TDATE As String = Request.QueryString("td") & ""
        DOC_NO = DOC_NO.Replace("-", "").Trim
        DOCA5 = DOCA5.Replace("-", "").Trim
        HOS = HOS.Replace("-", "").Trim
        FDATE = FDATE.Replace("-", "").Trim
        TDATE = TDATE.Replace("-", "").Trim

        ltr1.Text = ""
        If DOC_NO = "" Then
            Dim HTML As String = LOAD_DOCA5_BY_HOS(FDATE, TDATE, HOS, DOCA5)
            ltr1.Text = HTML
        Else
            Dim HTML As String = LOAD_DOCA5_BY_DOC_NO(DOC_NO, DOCA5)
            ltr1.Text = HTML

        End If
    End Sub


    Private Function LOAD_DOCA5_BY_HOS(FDATE As String, TDATE As String, HOS As String, DOCA5 As String) As String
        Dim SQL As String = "SELECT a.id FROM tb_transection a WHERE a.inactive = 0 AND a.hospital_id = @HOS AND (format(a.doc_date,'yyyy-MM-dd') between '@FDATE' and '@TDATE')"
        SQL = SQL.Replace("@FDATE", FDATE)
        SQL = SQL.Replace("@TDATE", TDATE)
        SQL = SQL.Replace("@HOS", HOS)
        Dim dt As DataTable = Utilities.CONNECTDATABASE(SQL)

        Dim HTML As String = ""
        For i = 0 To dt.Rows.Count - 1
            Dim DOC_NO As String = dt.Rows(i)("ID") & ""
            HTML &= LOAD_DOCA5_BY_DOC_NO(DOC_NO, DOCA5)
        Next
        Return HTML
    End Function

    Private Function LOAD_DOCA5_BY_DOC_NO(DOC_NO As String, DOCA5 As String) As String
        Dim PATH As String = Server.MapPath("..\..\") & "DocA5\imgs\" & Val(DOC_NO).ToString("000000000")
        Dim arrPATH As String() = {"\doc011.png", "\doc012.png", "\doc02.png", "\doc03.png", "\doc04.png", "\doc05.png"}

        Dim HTML As String = ""

        If DOCA5 <> "" Then
            DOCA5 = DOCA5.ToLower
            Dim indx As Byte = 0
            If DOCA5 = "doc011" Then indx = 0
            If DOCA5 = "doc012" Then indx = 1
            If DOCA5 = "doc02" Then indx = 2
            If DOCA5 = "doc03" Then indx = 3
            If DOCA5 = "doc04" Then indx = 4
            If DOCA5 = "doc05" Then indx = 5
            Dim imgPATH As String = PATH & arrPATH(indx)
            If System.IO.File.Exists(imgPATH) Then
                Dim bytes As Byte() = System.IO.File.ReadAllBytes(imgPATH)
                Dim base64String As String = "data:image/png;base64," & Convert.ToBase64String(bytes, 0, bytes.Length)
                HTML &= "<img class='image' src='" & base64String & "' onclick='openDoc(" & indx & "," & DOC_NO & ")'/>"
                'Response.Redirect("doc/?doc=" & arrPATH(indx).Replace("\", "").Replace(".png", "") & "&no=" & DOC_NO)
            End If
        Else
            For i = 0 To arrPATH.Length - 1
                Dim imgPATH As String = PATH & arrPATH(i)
                If System.IO.File.Exists(imgPATH) Then
                    Dim bytes As Byte() = System.IO.File.ReadAllBytes(imgPATH)
                    Dim base64String As String = "data:image/png;base64," & Convert.ToBase64String(bytes, 0, bytes.Length)
                    HTML &= "<img class='image' src='" & base64String & "' onclick='openDoc(" & i & "," & DOC_NO & ")'/>"
                End If
            Next
        End If
        For i = 0 To 30
            Dim imgPATH As String = PATH & "\detail" & i.ToString("00") & ".png"
            If System.IO.File.Exists(imgPATH) Then
                Dim bytes As Byte() = System.IO.File.ReadAllBytes(imgPATH)
                Dim base64String As String = "data:image/png;base64," & Convert.ToBase64String(bytes, 0, bytes.Length)
                HTML &= "<img class='image' src='" & base64String & "' onclick='openDocDTL(""" & i.ToString("00") & """," & DOC_NO & ")'/>"
            End If
        Next
        Return HTML
    End Function

End Class
