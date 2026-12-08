<template>
  <div class="bg-white shadow px-4">
    <div v-if="this.success!=null" class="alert alert-success" id="success-alert">{{this.success}}</div>

    <div class="tw-form-group relative">
      <div class="flex flex-wrap lg:flex-row justify-between">
         <div class=""></div>
         <div class="relative flex items-center py-2">
            <div class="flex items-center">
              <a href="#" class="bg-blue-500 rounded text-sm text-white px-2 py-1 whitespace-nowrap flex items-center" @click="addRow()">
                  <span class="mx-1 text-sm font-semibold">Add New</span>
                  <svg version="1.1" id="Capa_1" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" x="0px" y="0px" viewBox="0 0 409.6 409.6" xml:space="preserve" class="w-3 h-3 fill-current text-white"><g><g><path d="M392.533,187.733H221.867V17.067C221.867,7.641,214.226,0,204.8,0s-17.067,7.641-17.067,17.067v170.667H17.067 C7.641,187.733,0,195.374,0,204.8s7.641,17.067,17.067,17.067h170.667v170.667c0,9.426,7.641,17.067,17.067,17.067 s17.067-7.641,17.067-17.067V221.867h170.667c9.426,0,17.067-7.641,17.067-17.067S401.959,187.733,392.533,187.733z"></path></g></g></svg>
              </a>
            </div>
         </div>
      </div>
    </div>

    <div class="tw-form-group" data-testid="holiday-rows">
      <div v-for="(input, index) in inputs" :key="index" class="flex flex-wrap items-start gap-3 py-3 border-b border-gray-200" data-testid="holiday-row">
        <div class="w-full sm:w-48">
          <label class="tw-form-label" :for="'date'+index">Date<span class="text-red-500">*</span></label>
          <input type="date" name="date" v-model="input.date" class="tw-form-control w-full" :id="'date'+index" data-testid="holiday-date">
          <span v-if="errors['date'+index]" class="text-red-500 text-xs font-semibold">{{errors['date'+index][0]}}</span>
        </div>
        <div class="flex-1 min-w-0">
          <label class="tw-form-label" :for="'title'+index">Title<span class="text-red-500">*</span></label>
          <div class="flex items-center gap-2">
            <input type="text" name="title" v-model="input.title" class="tw-form-control w-full min-w-0" :id="'title'+index" placeholder="Enter Title" :maxlength="25" data-testid="holiday-title">
            <span class="text-gray-700 text-xs whitespace-nowrap" v-text="(25 - input.title.length)+'/'+25"></span>
            <button type="button" class="ds-btn ds-btn-ghost ds-btn-sm" @click="deleteRow(index)" title="Delete" aria-label="Delete row" data-testid="holiday-delete">
              <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18"></path><path d="M8 6V4h8v2"></path><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>
            </button>
          </div>
          <span v-if="errors['title'+index]" class="text-red-500 text-xs font-semibold">{{errors['title'+index][0]}}</span>
        </div>
      </div>
    </div>

    <div class="py-3">
      <a href="#" dusk="submit-btn" class="btn btn-primary submit-btn" @click="addHoliday()">Submit</a>
    </div>
  </div>
</template>

<script> 
  export default {
    props:['url'],
    data(){
      return {
        date:'',
        title:'',
        errors:[],
        success:null,
        inputs: [{
          date:'',
          title:'',
        }],
      }
    },

    methods:
    {
      addRow()
      {
        this.inputs.push({
          date:'',
          title:'',
        });
      },

      addHoliday()
      {
        this.errors=[];
        this.success=null;

        let formData=new FormData(); 

        formData.append('count',this.inputs.length);

        for(let i=0; i<this.inputs.length;i++)
        {
          if(typeof this.inputs[i]['date'] !== "undefined")
          {
            formData.append('date'+i,this.inputs[i]['date']);
          }
          else
          {
            formData.append('date'+i,'');
          }

          if(typeof this.inputs[i]['title'] !== "undefined")
          {
            formData.append('title'+i,this.inputs[i]['title']);
          }
          else
          {
            formData.append('title'+i,'');
          }
        }

        axios.post('/admin/holiday/add',formData,{headers: {'Content-Type': 'multipart/form-data'}}).then(response => {     
          this.success = response.data.success; 
          window.location.reload();
        }).catch(error => {
          this.errors = error.response.data.errors;
        });
      },

      deleteRow(index) 
      {
        this.inputs.splice(index,1);
      }
    },

  }

</script>