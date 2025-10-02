  export const setUsers = (state, values) => {
    state.alldata = values.data;
    state.path_image = values.path_image;
  }

  export const setUsersAllData = (state, values) => {
    state.alldata = values;
  }

  export const setUsersPathImage = (state, values) => {
    state.path_image = values;
  }

  export const setDepartment = (state, values) => {
    state.department = values;
    // console.log('department: -> ' + JSON.stringify(values));
  }

  export const setDepartment_level = (state, values) => {
    state.department_level = values;
    // console.log('department: -> ' + JSON.stringify(values));
  }  

  export const setUser = (state, values) => {
    state.user = values;
    // console.log('user: -> ' + JSON.stringify(values));
    if(values.length>0){
      let user_img = values[0].user_img+'';
      let arr = user_img.split("/");
      if(arr.length>1){
        user_img = arr[1]+'';
        if( user_img.substr(0,3)!='img'){state.user[0].user_img=user_img}
      }
      console.log(state.user);
    }
    //state.token = values.token;
  }
  export const setToken = (state, values) => {
    state.token = values;
  }

  export const setShowMenu = (state, values) => {
    state.showmenu = values;
  }

  