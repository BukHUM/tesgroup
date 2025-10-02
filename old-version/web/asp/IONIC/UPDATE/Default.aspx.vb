Imports System.Data
Imports Newtonsoft.Json

Partial Class IONIC_UPDATE_Default
    Inherits System.Web.UI.Page

    Protected Sub Page_Load(sender As Object, e As EventArgs) Handles Me.Load
        If Not IsPostBack Then
            'Session("auth_uodate") = "AUTH_OK"
            If Session("auth_uodate") = "AUTH_OK" Then
                Session.Remove("auth_uodate")
                LOAD_DATA()
            Else
                Response.Redirect("https://google.com")
            End If
        End If
    End Sub

    Private Sub LOAD_DATA()
        lblERR.Text = ""

        gv1.DataSource = Nothing
        gv1.DataBind()

        gv2.DataSource = Nothing
        gv2.DataBind()

        If cboACTION.SelectedValue = "UPDATE_ORDER" Then LOAD_ORDER()
        If cboACTION.SelectedValue = "UPDATE_HOSPITAL" Then LOAD_HOSPITAL()
    End Sub


    Private Sub LOAD_ORDER()
        Dim webClient As New System.Net.WebClient
        webClient.Encoding = System.Text.Encoding.UTF8
        Dim result_data As String = webClient.DownloadString("http://tes-systems.co.th/EQM/assets/php/transection/select_update_ord_date.php")
        Dim dt As New DataTable
        If result_data <> "[]" Then
            Try
                dt = JsonConvert.DeserializeObject(Of DataTable)(result_data)
            Catch ex As Exception
                dt = Nothing
                lblERR.Text = ex.Message
            End Try
        End If
        gv1.DataSource = dt
        gv1.DataBind()
        For i = 0 To gv1.Rows.Count - 1
            Dim txt As TextBox = gv1.Rows(i).FindControl("txtDATE")
            txt.Attributes.Add("onchange", "colorRED('" & txt.ClientID & "');")
        Next
    End Sub

    Private Sub LOAD_HOSPITAL()
        Dim webClient As New System.Net.WebClient
        webClient.Encoding = System.Text.Encoding.UTF8
        Dim result_data As String = webClient.DownloadString("http://tes-systems.co.th/EQM/assets/php/hospital/select_for_asp.php?uname=user@tes")
        Dim dt As New DataTable
        If result_data <> "[]" Then
            Try
                dt = JsonConvert.DeserializeObject(Of DataTable)(result_data)
                Session("dtUPDATE") = dt
            Catch ex As Exception
                dt = Nothing
                lblERR.Text = ex.Message
            End Try
        End If
        gv2.DataSource = dt
        gv2.DataBind()
    End Sub

    Protected Sub lnkSAVE_Click(sender As Object, e As EventArgs) Handles lnkSAVE.Click
        If cboACTION.SelectedValue = "UPDATE_ORDER" Then SAVE_ORDER()
        If cboACTION.SelectedValue = "UPDATE_HOSPITAL" Then SAVE_HOSPITAL()
    End Sub

    Private Sub SAVE_ORDER()
        For i = 0 To gv1.Rows.Count - 1
            Dim txt As TextBox = gv1.Rows(i).FindControl("txtDATE")
            If txt.Text <> "" Then
                Dim ORD_ID As String = gv1.Rows(i).Cells(1).Text
                Dim ORD_DATE_NEW As String = txt.Text
                Dim URL_UPDATE As String = "http://tes-systems.co.th/EQM/assets/php/transection/update_ord_date.php?uname=save&id=@ID&new=@NEW"
                URL_UPDATE = URL_UPDATE.Replace("@ID", ORD_ID)
                URL_UPDATE = URL_UPDATE.Replace("@NEW", ORD_DATE_NEW)
                Dim webClient As New System.Net.WebClient
                Dim result_data As String = webClient.DownloadString(URL_UPDATE)
            End If
        Next
        LOAD_ORDER()
    End Sub

    Private Sub SAVE_HOSPITAL()
        lblERR.Text = ""
        Try
            Dim dt As DataTable = Session("dtUPDATE")
            For i = 0 To dt.Rows.Count - 1
                Dim txtZONE As TextBox = gv2.Rows(i).FindControl("txtZONE")
                Dim txtHOS_CODE As TextBox = gv2.Rows(i).FindControl("txtHOS_CODE")
                Dim ZONE As String = txtZONE.Text.Trim
                Dim HOS_CODE As String = txtHOS_CODE.Text.Trim
                If ZONE = dt.Rows(i)("zone_id") & "" And HOS_CODE = dt.Rows(i)("hospital_code") & "" Then
                    '...
                Else
                    Dim URL_UPDATE As String = "http://tes-systems.co.th/EQM/assets/php/hospital/update_zone_and_code.php?uname=save&zone=@ZONE&code=@CODE&id=@ID"
                    URL_UPDATE = URL_UPDATE.Replace("@ID", dt.Rows(i)("hospital_id") & "")
                    URL_UPDATE = URL_UPDATE.Replace("@ZONE", ZONE)
                    URL_UPDATE = URL_UPDATE.Replace("@CODE", HOS_CODE)
                    Dim webClient As New System.Net.WebClient
                    Dim result_data As String = webClient.DownloadString(URL_UPDATE)
                End If
            Next
        Catch ex As Exception
            lblERR.Text = ex.Message
        End Try
        If lblERR.Text = "" Then LOAD_HOSPITAL()
    End Sub

    Protected Sub cboACTION_SelectedIndexChanged(sender As Object, e As EventArgs) Handles cboACTION.SelectedIndexChanged
        LOAD_DATA()
    End Sub
End Class


