<template>

	<div class="mb-4">
		<div>
			<b>{{ question.question.fr }}</b>
			<!--<br />
			<span >
				<small><i>{{ question.question.en }}</i></small>
			</span>-->
		</div>

		<div class="btn-group" role="group" aria-label="Basic radio toggle button group">

			<template v-for="(answer) in answers">
				<input class="btn-check" type="radio" :name="radioName" :id="answer.id" autocomplete="off"
					v-model="value"
					v-bind:value="answer.answer">
				<label :class="'btn btn-sm btn-outline-' + answer.variant" :for="answer.id">
					{{ answer.text }}
				</label>
			</template>
		</div>


	</div>

</template>

<style>

	
</style>

<script>


export default {
	
	props: ["question", "responses"],

	data() {

		return {
			
		}
	},

	watch: {
		
	},

	mounted() {
		
	},

	computed: {
		value:{
			get(){
				if (this.responses[this.question.id] !== undefined) return this.responses[this.question.id];
				return "";
			},
			set(answer){
				this.setAnswer(answer);
			}
		},

		answers(){
			let id = "ennea_question_" + this.question.id;

			return [
				{
					id: id + "_0",
					answer: "0",
					text: "Pas d'accord",
					variant: "danger"
				},
				{
					id: id + "_2",
					answer: "2",
					text: "Pas trop d'accord",
					variant: "secondary"
				},
				{
					id: id + "_8",
					answer: "8",
					text: "plutôt d'accord",
					variant: "success"
				},
				{
					id: id + "_10",
					answer: "10",
					text: "D'accord",
					variant: "success"
				}
				
			];
		},

		radioName(){
			return "ennea_question_" + this.question.id;
		}



	},

	methods: {
		setAnswer(answer){
			this.$emit('answer', this.question.id, answer )
		}

	}
}

</script>
