Public Class PDF_REPORTS_default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(ByVal sender As Object, ByVal e As System.EventArgs) Handles Me.Load
        If Not IsPostBack Then
            Dim P As New PDF.classPDF.PARAMS 'PDF.PARAMS
            P.PARAM_REPORT_ID = Request.QueryString("rid") & ""
            P.PARAM_FDATE = Request.QueryString("fd") & ""
            P.PARAM_TDATE = Request.QueryString("td") & ""
            P.PARAM_HOSPITAL_ID = Request.QueryString("hid") & ""
            P.PARAM_FACTORY_ID = Request.QueryString("fid") & ""
            P.PARAM_EMP_ID = Request.QueryString("eid") & ""
            Session("PARAMS") = P

            Dim URL_ As String = REPORT_URL(P.PARAM_REPORT_ID)
            'MsgBox(URL_)
            Response.Redirect(URL_)
        End If
    End Sub

    Private Function REPORT_URL(REPORT_ID As String) As String
        Dim REPORT_ As String = ".\"
        Dim REPORT_NAME As String = ""
        If REPORT_ID = "1" Then REPORT_NAME = "REPORT1\REPORT1.aspx"
        If REPORT_ID = "2" Then REPORT_NAME = "REPORT2\REPORT2.aspx"
        If REPORT_ID = "3" Then REPORT_NAME = "REPORT3\REPORT3.aspx"
        If REPORT_ID = "4" Then REPORT_NAME = "REPORT4\REPORT4.aspx"
        REPORT_ &= REPORT_NAME
        Return REPORT_
    End Function

End Class
